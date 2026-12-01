<?php

namespace App\Livewire\Super;

use App\Models\SuperAdmin;
use App\Models\SuperAuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** The people who run the platform: add, edit, reset their two-step sign in, remove. */
#[Layout('layouts.super')]
class Team extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public function create(): void
    {
        $this->reset(['editingId', 'name', 'email', 'password']);
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $admin = SuperAdmin::findOrFail($id);
        $this->editingId = $admin->id;
        $this->name = $admin->name;
        $this->email = $admin->email;
        $this->password = '';
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('super_admins', 'email')->ignore($this->editingId)],
            'password' => $this->editingId ? ['nullable', Password::min(10)] : ['required', Password::min(10)],
        ]);

        $admin = SuperAdmin::updateOrCreate(['id' => $this->editingId], array_filter([
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password ?: null,
        ]));

        SuperAuditLog::record($this->editingId ? 'team.updated' : 'team.added', null, ['admin' => $admin->email, 'password_changed' => $this->password ? 'yes' : 'no']);
        $this->showModal = false;
        session()->flash('status', $this->editingId ? 'Saved.' : "{$admin->email} added. They set up two-step sign in at their first sign-in.");
    }

    /** Lost phone: they set up the authenticator again at next sign-in. */
    public function resetTwoFactor(int $id): void
    {
        $admin = SuperAdmin::findOrFail($id);
        $admin->disableTwoFactor();
        SuperAuditLog::record('team.2fa_reset', null, ['admin' => $admin->email]);
        session()->flash('status', "Two-step sign in reset for {$admin->email}.");
    }

    public function delete(int $id): void
    {
        abort_if($id === Auth::guard('super')->id(), 403, 'You cannot remove yourself.');
        abort_if(SuperAdmin::count() <= 1, 403, 'The platform needs at least one super admin.');

        $admin = SuperAdmin::findOrFail($id);
        $admin->delete();
        SuperAuditLog::record('team.removed', null, ['admin' => $admin->email]);
    }

    public function render()
    {
        return view('livewire.super.team', [
            'admins' => SuperAdmin::orderBy('name')->get(),
            'me' => Auth::guard('super')->id(),
        ]);
    }
}
