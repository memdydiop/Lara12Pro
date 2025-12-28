<?php
// app/Domain/Users/Data/UserData.php
namespace App\Domain\Users\Data;

use Spatie\LaravelData\Data;

class UserData extends Data
{
    public function __construct(
        public string $name,
        public string $email,
        public string $role,
        public ?string $password = null,
        public ?string $phone = null,
        public ?string $username = null,
        public string $country = 'CI',
    ) {}
}