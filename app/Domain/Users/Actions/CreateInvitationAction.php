<?php

// app/Domain/Users/Actions/CreateInvitationAction.php
namespace App\Domain\Users\Actions;

use App\Domain\Users\Models\Invitation;
use App\Domain\Users\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Validation\ValidationException;

class CreateInvitationAction
{
    public function execute(string $email, string $role, int $sentById): Invitation
    {
        $email = strtolower(trim($email));

        // 1. Validations Métier
        if (User::where('email', $email)->exists()) {
             throw ValidationException::withMessages(['email' => 'Cet utilisateur possède déjà un compte.']);
        }

        // On vérifie s'il y a une invit valide (logique extraite de ton modèle)
        $existing = Invitation::where('email', $email)->valid()->first();
        if ($existing) {
             throw ValidationException::withMessages(['email' => "Une invitation valide existe déjà."]);
        }

        // 2. Création
        return Invitation::create([
            'email'      => $email,
            'role'       => Role::where('name', $role)->exists() ? $role : Invitation::DEFAULT_ROLE,
            'sent_by'    => $sentById,
            'expires_at' => now()->addDays(Invitation::DEFAULT_EXPIRY_DAYS), //
            'token'      => Invitation::generateToken(),
        ]);
        
        // Note: L'envoi du mail se ferait ici via un Event ou directement Mail::to()...
    }
}