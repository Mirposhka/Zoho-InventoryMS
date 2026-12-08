<?php

namespace App\Http\Controllers;

use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin');
    }

    public function index()
    {
        return view('user.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'staff'])],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);
        $user->role = $validated['role'];
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'User created.',
        ]);
    }

    public function edit($id)
    {
        return User::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'role' => ['required', Rule::in(['admin', 'staff'])],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $user = User::findOrFail($id);

        if (
            $user->role === 'admin' &&
            $validated['role'] !== 'admin' &&
            User::where('role', 'admin')->count() <= 1
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot demote the last remaining administrator.',
            ], 422);
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role = $validated['role'];

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'User updated.',
        ]);
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ((int) $user->id === (int) Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot delete your own account.',
            ], 422);
        }

        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete the last remaining administrator.',
            ], 422);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted.',
        ]);
    }

    public function apiUsers()
    {
        return DataTables::eloquent(User::query())
            ->editColumn('role', function (User $user) {
                $class = $user->role === 'admin' ? 'ims-badge ims-badge-accent' : 'ims-badge ims-badge-neutral';

                return '<span class="'.$class.'">'.e(ucfirst($user->role)).'</span>';
            })
            ->addColumn('action', function (User $user) {
                return '<div class="ims-row-actions">'
                    .'<button type="button" onclick="editForm('.$user->id.')" class="btn btn-default btn-xs"><i class="fa fa-pencil"></i> Edit</button> '
                    .'<button type="button" onclick="deleteData('.$user->id.')" class="btn btn-danger btn-xs"><i class="fa fa-trash-o"></i> Delete</button>'
                    .'</div>';
            })
            ->rawColumns(['role', 'action'])
            ->make(true);
    }
}
