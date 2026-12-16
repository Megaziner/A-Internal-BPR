<?php
namespace App\Models;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
class User extends Authenticatable implements FilamentUser {
    use HasApiTokens, HasRoles;
    protected $guard_name='web';
    protected $fillable=['username','name','email','password','active'];
    protected $hidden=['password','remember_token'];
    protected function casts(): array {return ['active'=>'boolean','password'=>'hashed'];}
    public function canAccessPanel(Panel $panel): bool {return \App\Domain\Access::canViewOperations($this);}
}
