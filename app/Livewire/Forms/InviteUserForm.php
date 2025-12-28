<?php
// app/Livewire/Forms/InviteUserForm.php
namespace App\Livewire\Forms;

use Livewire\Form;
use Livewire\Attributes\Validate;

class InviteUserForm extends Form
{
    #[Validate('required|email')]
    public string $email = '';

    #[Validate('required|string|exists:roles,name')]
    public string $role = 'user';
    
    //public function resetForm(): void
    //{
    //    $this->reset(['email', 'role']);
    //}
    
    //public function rules(): array
    //{
    //    return [
    //        'email' => 'required|email|unique:users,email',
    //        'role' => 'required|string|exists:roles,name',
    //    ];
    //}
    
    //public function messages(): array
    //{
    //    return [
    //        'email.required' => 'L\'email est requis.',
    //        'email.email' => 'Veuillez fournir une adresse email valide.',
    //        'email.unique' => 'Un utilisateur avec cet email existe déjà.',
    //        'role.required' => 'Le rôle est requis.',
    //        'role.exists' => 'Le rôle sélectionné n\'existe pas.',
    //    ];
    //}
}