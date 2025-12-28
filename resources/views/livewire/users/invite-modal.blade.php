<?php   
use Livewire\Volt\Component;
use App\Domain\Users\Actions\CreateInvitationAction;
use Livewire\Attributes\Validate;

new class extends Component {
    #[Validate('required|email|unique:users,email|unique:invitations,email')]
    public string $email = '';
    
    #[Validate('required')]
    public string $role = 'editor';

    public function invite(CreateInvitationAction $action)
    {
        $this->validate();
        $action->execute($this->email, $this->role);
        
        $this->dispatch('close-modal');
        $this->dispatch('notify', 'Invitation envoyée !');
    }
};
?>

<form wire:submit="invite">
    <input wire:model="email" type="email" placeholder="Email du collaborateur">
    <select wire:model="role">
        <option value="editor">Éditeur</option>
        <option value="admin">Admin</option>
    </select>
    <button type="submit">Envoyer l'invitation</button>
</form>