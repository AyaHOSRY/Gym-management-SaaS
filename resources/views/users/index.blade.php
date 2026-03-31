<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-xl text-gray-800 leading-tight">Team Members</h2>
                <p class="text-sm text-gray-500 mt-0.5">Manage the staff and members of your gym</p>
            </div>
            @role('Owner|Admin')
            <button onclick="document.getElementById('add-user-modal').classList.remove('hidden')"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-lg hover:bg-indigo-700 transition">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Add User
            </button>
            @endrole
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">

            {{-- Flash messages --}}
            @if (session('success'))
                <div class="rounded-lg bg-green-50 border border-green-200 p-4 text-green-800 text-sm font-medium flex items-center gap-2">
                    <svg class="h-4 w-4 text-green-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="rounded-lg bg-red-50 border border-red-200 p-4 text-red-800 text-sm font-medium">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Role filter --}}
            <div class="flex flex-wrap gap-2">
                @php
                    $roles = ['', 'Owner', 'Admin', 'Trainer', 'Member'];
                    $labels = ['' => 'All', 'Owner' => 'Owners', 'Admin' => 'Admins', 'Trainer' => 'Trainers', 'Member' => 'Members'];
                @endphp
                @foreach ($roles as $r)
                    <a href="{{ route('users.index', $r ? ['role' => $r] : []) }}"
                       class="px-3 py-1.5 rounded-full text-xs font-semibold border transition
                           {{ request('role', '') === $r
                               ? 'bg-indigo-600 text-white border-indigo-600'
                               : 'bg-white text-gray-600 border-gray-200 hover:border-indigo-400 hover:text-indigo-600' }}">
                        {{ $labels[$r] }}
                    </a>
                @endforeach
            </div>

            {{-- Users table --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                @if ($users->isEmpty())
                    <div class="text-center py-20 text-gray-400">
                        <svg class="mx-auto h-10 w-10 mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <p class="font-medium">No users found.</p>
                        @role('Owner|Admin')
                        <p class="text-sm mt-1">Click <strong>Add User</strong> to get started.</p>
                        @endrole
                    </div>
                @else
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">User</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Role</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider hidden sm:table-cell">Joined</th>
                                @role('Owner|Admin')
                                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                                @endrole
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @foreach ($users as $member)
                                @php
                                    $role = $member->getRoleNames()->first() ?? 'No role';
                                    $roleColors = [
                                        'Owner'   => 'purple',
                                        'Admin'   => 'blue',
                                        'Trainer' => 'green',
                                        'Member'  => 'gray',
                                    ];
                                    $color = $roleColors[$role] ?? 'gray';
                                    $isOwner  = $role === 'Owner';
                                    $isSelf   = $member->id === auth()->id();
                                @endphp
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="h-9 w-9 rounded-full bg-indigo-100 flex items-center justify-center
                                                text-sm font-bold text-indigo-700 shrink-0">
                                                {{ strtoupper(substr($member->name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <p class="text-sm font-semibold text-gray-900">
                                                    {{ $member->name }}
                                                    @if ($isSelf)
                                                        <span class="text-xs text-indigo-500 font-normal">(you)</span>
                                                    @endif
                                                </p>
                                                <p class="text-xs text-gray-500">{{ $member->email }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                                            bg-{{ $color }}-100 text-{{ $color }}-700">
                                            {{ $role }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500 hidden sm:table-cell">
                                        {{ $member->created_at->format('M j, Y') }}
                                    </td>
                                    @role('Owner|Admin')
                                    <td class="px-6 py-4 text-right">
                                        @if (! $isOwner && ! $isSelf)
                                            <div class="flex items-center justify-end gap-2">
                                                {{-- Edit button --}}
                                                <button
                                                    onclick="openEditModal({{ json_encode(['id' => $member->id, 'name' => $member->name, 'email' => $member->email, 'role' => $role]) }})"
                                                    class="px-3 py-1.5 text-xs font-medium text-gray-600 border border-gray-200
                                                        rounded-lg hover:bg-gray-50 transition">
                                                    Edit
                                                </button>
                                                {{-- Delete button --}}
                                                <form method="POST"
                                                      action="{{ route('users.destroy', $member) }}"
                                                      onsubmit="return confirm('Remove {{ addslashes($member->name) }} from your gym?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit"
                                                            class="px-3 py-1.5 text-xs font-medium text-red-600 border border-red-200
                                                                rounded-lg hover:bg-red-50 transition">
                                                        Remove
                                                    </button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="text-xs text-gray-300">—</span>
                                        @endif
                                    </td>
                                    @endrole
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    @if ($users->hasPages())
                        <div class="px-6 py-4 border-t border-gray-100">
                            {{ $users->links() }}
                        </div>
                    @endif
                @endif
            </div>

        </div>
    </div>

    {{-- ── Add User Modal ──────────────────────────────────────────────────── --}}
    @role('Owner|Admin')
    <div id="add-user-modal"
         class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
            <div class="flex items-center justify-between mb-5">
                <h3 class="font-bold text-lg text-gray-900">Add Team Member</h3>
                <button onclick="document.getElementById('add-user-modal').classList.add('hidden')"
                        class="text-gray-400 hover:text-gray-600 text-xl leading-none">✕</button>
            </div>

            <form method="POST" action="{{ route('users.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                    <input name="name" type="text" required placeholder="e.g. Jane Smith"
                           value="{{ old('name') }}"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm
                               focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                    @error('name')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                    <input name="email" type="email" required placeholder="jane@example.com"
                           value="{{ old('email') }}"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm
                               focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                    @error('email')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <input name="password" type="password" required placeholder="Min 8 characters"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm
                               focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                    @error('password')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                    <select name="role" required
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm
                                focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                        <option value="">Select a role…</option>
                        <option value="Member"  {{ old('role') === 'Member'  ? 'selected' : '' }}>Member</option>
                        <option value="Trainer" {{ old('role') === 'Trainer' ? 'selected' : '' }}>Trainer</option>
                        <option value="Admin"   {{ old('role') === 'Admin'   ? 'selected' : '' }}>Admin</option>
                    </select>
                    @error('role')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button"
                            onclick="document.getElementById('add-user-modal').classList.add('hidden')"
                            class="px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-600 hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-semibold hover:bg-indigo-700">
                        Add Member
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Edit User Modal ─────────────────────────────────────────────────── --}}
    <div id="edit-user-modal"
         class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
            <div class="flex items-center justify-between mb-5">
                <h3 class="font-bold text-lg text-gray-900">Edit Member</h3>
                <button onclick="document.getElementById('edit-user-modal').classList.add('hidden')"
                        class="text-gray-400 hover:text-gray-600 text-xl leading-none">✕</button>
            </div>

            <form id="edit-user-form" method="POST" action="" class="space-y-4">
                @csrf @method('PUT')

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                    <input id="edit-name" name="name" type="text" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm
                               focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                    <input id="edit-email" name="email" type="email" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm
                               focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                    <select id="edit-role" name="role" required
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm
                                focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                        <option value="Member">Member</option>
                        <option value="Trainer">Trainer</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button"
                            onclick="document.getElementById('edit-user-modal').classList.add('hidden')"
                            class="px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-600 hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-semibold hover:bg-indigo-700">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(user) {
            document.getElementById('edit-name').value  = user.name;
            document.getElementById('edit-email').value = user.email;
            document.getElementById('edit-role').value  = user.role;
            document.getElementById('edit-user-form').action = '/users/' + user.id;
            document.getElementById('edit-user-modal').classList.remove('hidden');
        }

        // Re-open the add modal if validation failed on store
        @if ($errors->any() && old('_token'))
            document.getElementById('add-user-modal').classList.remove('hidden');
        @endif
    </script>
    @endrole

</x-app-layout>
