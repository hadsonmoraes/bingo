<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\StoreUserRequest;
use App\Models\AdminAuditLog;
use App\Models\Card;
use App\Models\Game;
use App\Models\GameParticipation;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    private function audit(Request $request, string $action, string $subjectType, ?int $subjectId, array $details = []): void
    {
        AdminAuditLog::create([
            'admin_id' => $request->user()?->id,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'details' => $details,
        ]);
    }

    public function index()
    {
        $stats = [
            'total_users' => User::count(),
            'total_admins' => User::where('role', 'admin')->count(),
            'total_organizers' => User::where('role', 'organizer')->count(),
            'total_participants' => User::where('role', 'participant')->count(),
            'blocked_users' => User::whereNotNull('blocked_at')->count(),
            'deleted_users' => User::onlyTrashed()->count(),
            'total_games' => Game::count(),
            'active_games' => Game::whereIn('status', [Game::STATUS_SETUP, Game::STATUS_IN_PROGRESS, Game::STATUS_PAUSED])->count(),
            'finished_games' => Game::where('status', Game::STATUS_FINISHED)->count(),
            'deleted_games' => Game::onlyTrashed()->count(),
            'total_cards' => Card::count(),
            'total_participations' => GameParticipation::count(),
        ];

        return view('admin.dashboard', ['stats' => $stats]);
    }

    public function users(Request $request)
    {
        $query = User::withTrashed()->withCount(['games', 'participations']);

        if ($type = $request->query('type')) {
            $query->where('role', $type);
        }

        if ($status = $request->query('status')) {
            if ($status === 'blocked') {
                $query->whereNotNull('blocked_at');
            } elseif ($status === 'deleted') {
                $query->onlyTrashed();
            } elseif ($status === 'active') {
                $query->where('status', 'active')->whereNull('blocked_at')->whereNull('deleted_at');
            }
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(20)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $request->only(['type', 'status', 'search']),
        ]);
    }

    public function showUser($id)
    {
        $user = User::withTrashed()->findOrFail($id);
        $user->loadCount(['games', 'participations']);

        return view('admin.users.show', ['user' => $user]);
    }

    public function blockUser(Request $request, User $user)
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Não é possível bloquear um administrador.');
        }

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Não é possível bloquear a si mesmo.');
        }

        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $user->block($request->reason, $request->user());
        $this->audit($request, 'block', 'User', $user->id, ['reason' => $request->reason]);

        return back()->with('success', 'Usuário bloqueado com sucesso.');
    }

    public function unblockUser(Request $request, User $user)
    {
        $user->unblock();
        $this->audit($request, 'unblock', 'User', $user->id);

        return back()->with('success', 'Usuário desbloqueado com sucesso.');
    }

    public function deleteUser(Request $request, User $user)
    {
        if ($user->isAdmin()) {
            $adminsCount = User::where('role', 'admin')->count();
            if ($adminsCount <= 1) {
                return back()->with('error', 'Não é possível excluir o último administrador ativo.');
            }
        }

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Não é possível excluir a si mesmo.');
        }

        // MELHORIA-004: Transfere propriedade dos jogos para o admin que executa a exclusão
        $gamesCount = $user->games()->count();
        if ($gamesCount > 0) {
            $user->games()->update(['owner_id' => $request->user()->id]);

            // Registra a transferência no log de auditoria
            $this->audit($request, 'transfer_ownership', 'User', $user->id, [
                'games_transferred' => $gamesCount,
                'new_owner_id' => $request->user()->id,
                'new_owner_name' => $request->user()->name,
            ]);
        }

        $user->delete();
        $this->audit($request, 'soft_delete', 'User', $user->id);

        $message = 'Usuário excluído com sucesso.';
        if ($gamesCount > 0) {
            $message .= " {$gamesCount} jogo(s) transferido(s) para sua propriedade.";
        }

        return back()->with('success', $message);
    }

    public function restoreUser(Request $request, $id)
    {
        $user = User::withTrashed()->findOrFail($id);
        $user->restore();
        $this->audit($request, 'restore', 'User', $user->id);

        return back()->with('success', 'Usuário restaurado com sucesso.');
    }

    public function createUser()
    {
        return view('admin.users.create');
    }

    public function storeUser(StoreUserRequest $request)
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'role' => $request->role,
            'status' => $request->status,
        ]);

        $this->audit($request, 'create', 'User', $user->id, [
            'role' => $user->role,
            'status' => $user->status,
        ]);

        return redirect(route('admin.users.index'))
            ->with('success', "Usuário {$user->name} criado com o perfil {$user->role}.");
    }

    public function updateUserRole(Request $request, User $user)
    {
        if ($user->isAdmin() && $request->role !== 'admin') {
            $adminsCount = User::where('role', 'admin')->count();
            if ($adminsCount <= 1) {
                return back()->with('error', 'Não é possível remover o perfil de administrador do último administrador ativo.');
            }
        }

        if ($user->id === $request->user()->id && $request->role !== $user->role) {
            return back()->with('error', 'Não é possível alterar o próprio perfil.');
        }

        $request->validate([
            'role' => ['required', 'string', 'in:admin,organizer,participant'],
        ]);

        $previousRole = $user->role;
        $user->update(['role' => $request->role]);

        $this->audit($request, 'update_role', 'User', $user->id, [
            'previous_role' => $previousRole,
            'new_role' => $user->role,
        ]);

        return back()->with('success', "Perfil de {$user->name} alterado de {$previousRole} para {$user->role}.");
    }

    public function games(Request $request)
    {
        $query = Game::withTrashed()->with('owner');

        if ($status = $request->query('status')) {
            if ($status === 'active') {
                $query->whereIn('status', [Game::STATUS_SETUP, Game::STATUS_IN_PROGRESS, Game::STATUS_PAUSED]);
            } elseif ($status === 'finished') {
                $query->where('status', Game::STATUS_FINISHED);
            } elseif ($status === 'deleted') {
                $query->onlyTrashed();
            }
        }

        if ($search = $request->query('search')) {
            $query->where('name', 'like', "%{$search}%");
        }

        $games = $query->latest()->paginate(20)->withQueryString();

        return view('admin.games.index', [
            'games' => $games,
            'filters' => $request->only(['status', 'search']),
        ]);
    }

    public function deleteGame(Request $request, Game $game)
    {
        $game->delete();
        $this->audit($request, 'soft_delete', 'Game', $game->id);

        return back()->with('success', 'Jogo excluído com sucesso.');
    }

    public function restoreGame(Request $request, $id)
    {
        $game = Game::withTrashed()->findOrFail($id);
        $game->restore();
        $this->audit($request, 'restore', 'Game', $game->id);

        return back()->with('success', 'Jogo restaurado com sucesso.');
    }

    // Configuração da vitrine pública
    public function gallerySettings()
    {
        $enabled = Setting::isPublicGalleryEnabled();

        return view('admin.settings.gallery', ['enabled' => $enabled]);
    }

    public function updateGallerySettings(Request $request)
    {
        $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        Setting::set(Setting::KEY_PUBLIC_GALLERY_ENABLED, $request->boolean('enabled'));
        $this->audit($request, 'update_setting', 'Setting', null, [
            'key' => Setting::KEY_PUBLIC_GALLERY_ENABLED,
            'value' => $request->boolean('enabled'),
        ]);

        $message = $request->boolean('enabled')
            ? 'Vitrine pública ativada com sucesso.'
            : 'Vitrine pública desativada com sucesso.';

        return back()->with('success', $message);
    }

    public function trash(Request $request)
    {
        $type = $request->query('type', 'users');

        $data = [];
        switch ($type) {
            case 'users':
                $data['items'] = User::onlyTrashed()->latest('deleted_at')->paginate(20)->withQueryString();
                break;
            case 'games':
                $data['items'] = Game::onlyTrashed()->latest('deleted_at')->paginate(20)->withQueryString();
                break;
            case 'cards':
                $data['items'] = Card::onlyTrashed()->latest('deleted_at')->paginate(20)->withQueryString();
                break;
            case 'participations':
                $data['items'] = GameParticipation::onlyTrashed()->latest('deleted_at')->paginate(20)->withQueryString();
                break;
        }

        $data['type'] = $type;

        return view('admin.trash.index', $data);
    }

    public function restoreFromTrash(Request $request, $type, $id)
    {
        $model = match ($type) {
            'users' => User::withTrashed()->findOrFail($id),
            'games' => Game::withTrashed()->findOrFail($id),
            'cards' => Card::withTrashed()->findOrFail($id),
            'participations' => GameParticipation::withTrashed()->findOrFail($id),
            default => abort(404),
        };

        $model->restore();
        $this->audit($request, 'restore', $type, (int) $id);

        return back()->with('success', ucfirst($type).' restaurado com sucesso.');
    }

    public function forceDeleteFromTrash(Request $request, $type, $id)
    {
        $model = match ($type) {
            'users' => User::withTrashed()->findOrFail($id),
            'games' => Game::withTrashed()->findOrFail($id),
            'cards' => Card::withTrashed()->findOrFail($id),
            'participations' => GameParticipation::withTrashed()->findOrFail($id),
            default => abort(404),
        };

        $model->forceDelete();
        $this->audit($request, 'force_delete', $type, (int) $id);

        return back()->with('success', ucfirst($type).' excluído permanentemente.');
    }
}
