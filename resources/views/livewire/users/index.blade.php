<?php

use Livewire\Volt\Component;
use Livewire\WithPagination;
use App\Domain\Users\Models\User;
use App\Domain\Users\Actions\CreateInvitationAction;
use App\Livewire\Forms\InviteUserForm;
use Spatie\Permission\Models\Role;

new class extends Component {
    use WithPagination;

    public InviteUserForm $form;
    public bool $showInviteModal = false;

    // Pour l'affichage de la liste
    public string $search = '';

    public function invite(CreateInvitationAction $action)
    {
        $this->form->validate();

        try {
            $action->execute(
                $this->form->email, 
                $this->form->role, 
                auth()->id()
            );

            $this->showInviteModal = false;
            $this->form->reset();
            $this->dispatch('notify', variant: 'success', message: 'Invitation envoyée avec succès.');

        } catch (ValidationException $e) {
            $this->addError('form.email', $e->getMessage());
        }
    }

    public function with(): array
    {
        return [
            'users' => User::search($this->search) // Utilise ton scope search
                ->with('roles')
                ->latest()
                ->paginate(10),
            'roles' => Role::pluck('name', 'name'),
        ];
    }
};
?>

<x-layouts.app.page heading="Utilisateurs" subheading="">

    <x-slot:breadcrumbs>
        <flux:breadcrumbs.item href="#" icon="home" />
        <flux:breadcrumbs.item href="#">Blog</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>Post</flux:breadcrumbs.item>
    </x-slot:breadcrumbs>

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-gray-50">
                <tr>
                    <th class="p-4">Utilisateur</th>
                    <th class="p-4">Rôle</th>
                    <th class="p-4">Statut</th>
                    <th class="p-4">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($users as $user)
                <tr class="hover:bg-gray-50">
                    <td class="p-4">
                        <div class="flex items-center gap-3">
                            <img src="{{ $user->avatar() }}" class="w-10 h-10 rounded-full">
                            <div>
                                <div class="font-medium">{{ $user->name }}</div>
                                <div class="text-sm text-gray-500">{{ $user->email }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="p-4">
                        <span class="badge">{{ $user->primary_role }}</span>
                    </td>
                    <td class="p-4">
                        @if($user->is_verified)
                            <span class="text-green-600 text-sm">Vérifié</span>
                        @else
                            <span class="text-orange-500 text-sm">En attente</span>
                        @endif
                    </td>
                    <td class="p-4">
                        </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4">
            {{ $users->links() }}
        </div>
    </div>

    @if($showInviteModal)
    <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg w-full max-w-md">
            <h3 class="text-lg font-bold mb-4">Inviter un nouveau membre</h3>
            
            <form wire:submit="invite">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium">Email</label>
                        <input type="email" wire:model="form.email" class="input w-full">
                        @error('form.email') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium">Rôle</label>
                        <select wire:model="form.role" class="input w-full">
                            @foreach($roles as $role)
                                <option value="{{ $role }}">{{ ucfirst($role) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex justify-end gap-2 mt-6">
                    <button type="button" wire:click="$set('showInviteModal', false)" class="btn-secondary">Annuler</button>
                    <button type="submit" class="btn-primary">Envoyer</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</x-layouts.app.page>