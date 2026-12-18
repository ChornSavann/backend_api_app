<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\Interface\UserServiceInterface;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    private UserServiceInterface $userService;

    public function __construct(UserServiceInterface $userService)
    {
        $this->userService = $userService;
    }
    public function getUser()
    {
        $users = User::with('role')->get()->map(function ($user) {
            $user->image_url = $user->image ? asset('storage/' . $user->image) : null;

            $user->role_id = $user->role_id ?? $user->role?->id;
            return $user;
        });

        return response()->json([
            'success' => true,
            'data'    => $users
        ]);
    }

    public function index(): JsonResponse
    {
        $users = $this->userService->getAllUsers();
        return response()->json([
            "success" => true,
            "message" => "Users retrieved successfully",
            "data" => $users
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $user = $this->userService->getUserById($id);
        if ($user) {
            return response()->json([
                "success" => true,
                "message" => "User retrieved successfully",
                "data" => $user
            ]);
        } else {
            return response()->json([
                "success" => false,
                "message" => "User not found"
            ], 404);
        }
    }

    public function store(Request $request): JsonResponse
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'phone' => 'nullable|string|max:20',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = $this->userService->createUser($validatedData, $request->file('image'));

        event(new Registered($user));

        return response()->json([
            "success" => true,
            "message" => "User created successfully.",
            "data" => $user
        ], 200);
    }



    public function update(Request $request, int  $id): JsonResponse
    {
        $validatedData = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|string|email|max:255|unique:users,email,' . $id,
            'password' => 'nullable|string|min:6',
            'phone' => 'nullable|string|max:20',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = $this->userService->updateUser($id, $validatedData, $request->file('image'));

        if (!$user) {
            return response()->json([
                "success" => false,
                "message" => "User not found"
            ], 404);
        } else {
            return response()->json([
                "success" => true,
                "message" => "User updated successfully",
                "data" => $user
            ], 200);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $deleted = $this->userService->deleteUser($id);
        if ($deleted) {
            return response()->json([
                "success" => true,
                "message" => "User deleted successfully"
            ]);
        } else {
            return response()->json([
                "success" => false,
                "message" => "User not found"
            ], 404);
        }
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->only('email', 'password');
        $user = $this->userService->loginUser($credentials);

        if ($user) {
            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                "success" => true,
                "message" => "Login successful",
                "data" => [
                    "user" => $user,
                    "token" => $token
                ]
            ]);
        } else {
            return response()->json([
                "success" => false,
                "message" => "Invalid credentials or email and password are incorrect"
            ], 401);
        }
    }

    // public function changePassword(Request $request): JsonResponse
    // {
    //     $validator = Validator::make($request->all(), [
    //         'current_password' => 'required',
    //         'new_password' => 'required|min:6',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => $validator->errors()->first()
    //         ], 422);
    //     }

    //     $user = $request->user();
    //     if (!Hash::check($request->current_password, $user->password)) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'ពាក្យសម្ងាត់បច្ចុប្បន្នមិនត្រឹមត្រូវទេ'
    //         ], 400);
    //     }

    //     $user->password = Hash::make($request->new_password);
    //     $user->save();

    //     return response()->json([
    //         'success' => true,
    //         'message' => 'ពាក្យសម្ងាត់ត្រូវបានផ្លាស់ប្ដូរដោយជោគជ័យ'
    //     ], 200);
    // }

    public function changePassword(Request $request): JsonResponse
    {
        $newPasswordInput = $request->input('new_password', $request->input('password'));
        $request->merge(['new_password' => $newPasswordInput]);

        $validator = Validator::make($request->all(), [
            'current_password' => 'required',
            'new_password'     => 'required|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'ពាក្យសម្ងាត់បច្ចុប្បន្នមិនត្រឹមត្រូវទេ',
            ], 400);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'ពាក្យសម្ងាត់ត្រូវបានផ្លាស់ប្ដូរដោយជោគជ័យ',
        ], 200);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'អ៊ីមែលនេះមិនមាននៅក្នុងប្រព័ន្ធទេ។'
            ], 422);
        }


        return response()->json([
            'success' => true,
            'message' => 'Instructions have been sent to your email.'
        ], 200);
    }

    public function updatePassword(Request $request): JsonResponse
    {

        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
            'password' => 'required|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 422);
        }


        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'រកមិនឃើញគណនីនេះទេ។'
            ], 404);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'ពាក្យសម្ងាត់ត្រូវបានកែប្រែដោយជោគជ័យ។'
        ], 200);
    }



    public function createuser(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role_id'  => 'required',
            'image'    => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        try {
            $user = new User();
            $user->name = $request->name;
            $user->email = $request->email;
            $user->phone = $request->phone;
            $user->password = Hash::make($request->password);


            $user->role_id = $request->role_id;

            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('users', 'public');
                $user->image = $path;
            }

            $user->save();

            return response()->json([
                'success' => true,
                'message' => 'បានបង្កើតអ្នកប្រើប្រាស់ថ្មីដោយជោគជ័យ!',
                'data'    => $user->load('role'),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'បរាជ័យ៖ ' . $e->getMessage(),
            ], 500);
        }
    }

    // public function updateuser(Request $request, int $id)
    // {
    //     $user = User::findOrFail($id);

    //     $request->validate([
    //         'name'     => 'required|string|max:255',
    //         'email'    => 'required|email|unique:users,email,' . $id,
    //         'phone'    => 'nullable|string|max:20',
    //         'password' => 'nullable|string|min:6',
    //         'role_id'  => 'required|exists:roles,id',
    //         'image'    => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
    //     ]);

    //     try {

    //         $user->name = $request->name;
    //         $user->email = $request->email;
    //         $user->phone = $request->phone;
    //         $user->role_id = $request->role_id;


    //         if ($request->filled('password')) {
    //             $user->password = Hash::make($request->password);
    //         }


    //         if ($request->hasFile('image')) {

    //             if ($user->image && Storage::disk('public')->exists($user->image)) {
    //                 Storage::disk('public')->delete($user->image);
    //             }

    //             $path = $request->file('image')->store('users', 'public');
    //             $user->image = $path;
    //         }

    //         $user->save();
    //         $user->image_url = $user->image ? asset('storage/' . $user->image) : null;

    //         return response()->json([
    //             'success' => true,
    //             'message' => 'បានកែប្រែព័ត៌មានអ្នកប្រើប្រាស់ដោយជោគជ័យ!',
    //             'data'    => $user->load('role'),
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'បរាជ័យក្នុងការកែប្រែ User៖ ' . $e->getMessage(),
    //         ], 500);
    //     }
    // }
    public function updateuser(Request $request, int $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email,' . $id,
            'phone'    => 'nullable|string|max:20',
            'password' => 'nullable|string|min:6',
            'role_id'  => 'required|exists:roles,id',
            'image'    => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        try {
            $user->name = $request->name;
            $user->email = $request->email;
            $user->phone = $request->phone;
            $user->role_id = $request->role_id;

            if ($request->filled('password')) {
                $user->password = Hash::make($request->password);
            }

            if ($request->hasFile('image')) {
                $uploadDir = public_path('users');
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                // លុបរូបភាពចាស់ក្នុង public/users បើមាន
                if ($user->image) {
                    $oldRelative = ltrim(preg_replace('#^(users/|storage/)#', '', $user->image), '/');
                    $oldFilePath = $uploadDir . DIRECTORY_SEPARATOR . basename($oldRelative);
                    if (is_file($oldFilePath)) {
                        @unlink($oldFilePath);
                    }
                }

                // រក្សាទុករូបភាពថ្មីក្នុង public/users
                $file = $request->file('image');
                $filename = time() . '_' . \Illuminate\Support\Str::random(8) . '.' . $file->getClientOriginalExtension();
                $file->move($uploadDir, $filename);

                // រក្សាទុក relative path "users/filename.ext" ក្នុង column image
                $user->image = 'users/' . $filename;
            }

            $user->save();

            $user->image_url = $user->image
                ? asset(ltrim($user->image, '/'))
                : null;

            return response()->json([
                'success' => true,
                'message' => 'បានកែប្រែព័ត៌មានអ្នកប្រើប្រាស់ដោយជោគជ័យ!',
                'data'    => $user->load('role'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'បរាជ័យក្នុងការកែប្រែ User៖ ' . $e->getMessage(),
            ], 500);
        }
    }

    public function updatePermissions(Request $request,int $id)
    {
        $request->validate([
            'allowed_pages' => 'required|array',
            'allowed_pages.*' => 'string',
        ]);

        $user = User::findOrFail($id);
        $user->allowed_pages = $request->allowed_pages;
        $user->save();

        return response()->json([
            'status' => true,
            'message' => 'បានរក្សាទុកសិទ្ធិប្រើប្រាស់ទំព័រដោយជោគជ័យ',
            'data' => $user,
        ]);
    }
}