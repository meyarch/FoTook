<details class="panel create-admin-panel">
    <summary><span><span class="eyebrow">Elevated access</span><strong>+ Create Admin</strong></span><span class="create-admin-hint">Create a new administrator account</span></summary>
    <form class="form-grid" method="POST" action="{{ route('admin.accounts.create-admin') }}">
        @csrf
        <label class="field"><span>Full name</span><input name="name" value="{{ old('name') }}" required maxlength="255"></label>
        <label class="field"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" required></label>
        <label class="field"><span>Password</span><input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
        <label class="field"><span>Confirm password</span><input type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"></label>
        <div class="field-wide"><button class="button button-dark" type="submit">Create admin account</button></div>
    </form>
</details>

<section class="panel users-panel">
    <div class="panel-heading"><div><span class="eyebrow">Account access</span><h2>Manage Users <span class="count-pill">{{ $users->count() }}</span></h2></div></div>
    <label class="search-box table-search"><span aria-hidden="true">⌕</span><input type="search" placeholder="Search users by name or email" aria-label="Search users by name or email" data-table-search></label>
    <div class="table-wrap">
        <table class="users-table" data-filter-table>
            <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @foreach($users as $user)
                    <tr>
                        <td class="account-user-cell"><strong>{{ $user->name }}</strong><span>{{ $user->email }}</span></td>
                        <td><span class="account-role">{{ ucfirst($user->role) }}</span></td>
                        <td><span class="account-status account-status-{{ $user->status }}">{{ ucfirst($user->status) }}</span>@if($user->suspended_until)<small class="account-status-until">Until {{ $user->suspended_until->format('M j, Y · g:i A') }}</small>@endif</td>
                        <td>
                            @if($user->is(auth()->user()))
                                <span class="muted-line">Protected</span>
                            @else
                                <button class="button button-outline account-manage-button" type="button" data-account-dialog-open="account-actions-{{ $user->id }}">Manage</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

@foreach($users as $user)
    @if(!$user->is(auth()->user()))
        <dialog class="account-actions-dialog" id="account-actions-{{ $user->id }}" aria-labelledby="account-actions-title-{{ $user->id }}">
            <header class="account-dialog-header"><div><span class="eyebrow">Account actions</span><h2 id="account-actions-title-{{ $user->id }}">{{ $user->name }}</h2><p>{{ $user->email }}</p></div><form method="dialog"><button class="button button-outline account-dialog-close" type="submit">Close</button></form></header>

            <form class="account-edit-form" method="POST" action="{{ route('admin.accounts.update', $user) }}">
                @csrf @method('PUT')
                <h3>Edit account</h3>
                <label class="field"><span>Name</span><input name="name" value="{{ $user->name }}" required maxlength="255"></label>
                <label class="field"><span>Email</span><input type="email" name="email" value="{{ $user->email }}" required></label>
                <label class="field"><span>Role</span><select name="role"><option value="customer" @selected($user->role === 'customer')>Customer</option><option value="photographer" @selected($user->role === 'photographer')>Photographer</option><option value="admin" @selected($user->role === 'admin')>Admin</option></select></label>
                <button class="button button-outline" type="submit">Save changes</button>
            </form>

            <div class="account-state-actions">
                <h3>Account status</h3>
                @if($user->status === 'active')
                    <form method="POST" action="{{ route('admin.accounts.suspend', $user) }}">
                        @csrf
                        <label class="field"><span>Suspend until</span><input type="datetime-local" name="suspended_until" min="{{ now()->format('Y-m-d\\TH:i') }}" required></label>
                        <label class="field"><span>Reason</span><input name="reason" required maxlength="1000"></label>
                        <button class="button button-outline" type="submit">Suspend account</button>
                    </form>
                @else
                    <p class="account-current-state">Currently {{ $user->status }}@if($user->status_reason): {{ $user->status_reason }}@endif</p>
                    <form method="POST" action="{{ route('admin.accounts.activate', $user) }}">@csrf<button class="button button-outline" type="submit">Activate account</button></form>
                @endif
            </div>

            <div class="account-danger-actions">
                <h3>Restricted actions</h3>
                <form method="POST" action="{{ route('admin.accounts.ban', $user) }}">
                    @csrf
                    <label class="field"><span>Ban reason</span><input name="reason" required maxlength="1000"></label>
                    <button class="button button-danger" type="submit">Ban account</button>
                </form>
                <form method="POST" action="{{ route('admin.accounts.delete', $user) }}" onsubmit="return confirm('Delete this user account? Accounts with history cannot be deleted.')">
                    @csrf @method('DELETE')
                    <button class="button button-danger button-outline" type="submit">Delete account</button>
                </form>
            </div>
        </dialog>
    @endif
@endforeach
