<?php

use Livewire\Volt\Component;
use App\Domain\Users\Models\Invitation;
use App\Domain\Users\Actions\RegisterUserAction;
use App\Domain\Users\Data\UserData;
use Livewire\Attributes\Layout;

new #[Layout('components.layouts.guest')] class extends Component {
    
    public string $token = '';
    public Invitation $invitation;

    // Champs du formulaire
    public string $name = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $phone = '';

    public function mount($token)
    {
        $this->token = $token;
        
        // On récupère l'invitation ou 404
        $this->invitation = Invitation::where('token', $token)->valid()->firstOrFail();
    }

    public function register(RegisterUserAction $action)
    {
        $validated = $this->validate([
            'name' => 'required|string|max:255',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string', // La normalisation se fera dans le UserData/Model
        ]);

        // Préparation du DTO
        $userData = new UserData(
            name: $this->name,
            email: $this->invitation->email, // Email verrouillé
            role: $this->invitation->role,   // Rôle verrouillé
            password: $this->password,
            phone: $this->phone
        );

        // Exécution de l'action
        $user = $action->execute($userData, $this->invitation);

        // Login et Redirection
        auth()->login($user);
        
        $this->redirect(route('dashboard'), navigate: true);
    }
};
?>

<div class="max-w-md w-full mx-auto bg-white p-8 rounded-lg shadow-md">
    <h2 class="text-2xl font-bold text-center mb-6">Finaliser votre compte</h2>
    
    <div class="mb-6 p-4 bg-blue-50 text-blue-800 rounded text-sm">
        Vous vous inscrivez en tant que <strong>{{ $invitation->email }}</strong> 
        pour le rôle de <strong>{{ ucfirst($invitation->role) }}</strong>.
    </div>

    <form wire:submit="register" class="space-y-4">
        <div>
            <label class="label">Nom complet</label>
            <input type="text" wire:model="name" class="input w-full" required autofocus>
            @error('name') <span class="error">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="label">Téléphone (Optionnel)</label>
            <input type="tel" wire:model="phone" class="input w-full">
            @error('phone') <span class="error">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="label">Mot de passe</label>
            <input type="password" wire:model="password" class="input w-full" required>
            @error('password') <span class="error">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="label">Confirmer le mot de passe</label>
            <input type="password" wire:model="password_confirmation" class="input w-full" required>
        </div>

        <button type="submit" class="btn-primary w-full py-2 mt-4">
            Créer mon compte
        </button>
    </form>
</div>