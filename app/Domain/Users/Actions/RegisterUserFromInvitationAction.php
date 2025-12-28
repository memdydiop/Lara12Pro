<?php

// app/Domain/Users/Actions/RegisterUserAction.php
namespace App\Domain\Users\Actions;

use App\Domain\Users\Models\User;
use App\Domain\Users\Models\Invitation;
use App\Domain\Users\Data\UserData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\Registered;

class RegisterUserAction
{
    public function execute(UserData $data, Invitation $invitation): User
    {
        return DB::transaction(function () use ($data, $invitation) {
            
            // Création de l'user (Ton modèle gère déjà la normalisation du téléphone)
            $user = User::create([
                'name'              => $data->name,
                'email'             => $data->email, // On force l'email de l'invit
                'password'          => Hash::make($data->password),
                'username'          => $data->username,
                'phone'             => $data->phone,
                'country'           => $data->country,
                'email_verified_at' => now(),
                'last_login_at'     => now(),
                'last_login_ip'     => request()->ip(),
            ]);

            // Assignation du rôle défini dans l'invitation
            $user->assignRole($invitation->role);

            // Validation de l'invitation
            $invitation->markAsAccepted();

            event(new Registered($user));

            return $user;
        });
    }
}