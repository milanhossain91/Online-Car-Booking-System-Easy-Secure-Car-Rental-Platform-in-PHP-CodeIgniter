<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\HostCreationMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use Laravel\Sanctum\PersonalAccessToken;
use Spatie\Permission\Models\Role;
use App\Models\CashBalance;
use App\Models\Host;
use App\Models\Country;
use App\Models\City;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function register(Request $request)
    {

        $validated = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required|email|unique:users',
            'password' => 'required',
            'roles' => 'required',
            // 'branch_id' => 'required',

        ]);

        if ($validated->fails()) {
            return response([
                'message' => $validated->errors(),
                'status' => 'error',
            ], 200);
        }
        DB::beginTransaction();
        try {

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'user_type' => 3,
            ]);

            $user->assignRole($request->roles);

            $token = $user->createToken($request->email)->plainTextToken;
            DB::commit();
            return response([
                'token' => $token,
                'message' => 'Registration Success',
                'status' => 'success',
            ], 201);
        } catch (\Exception $e) {
            DB::rollback();
            return response(
                [
                    "message" => $e->getMessage(),
                    "status" => "error",
                ],
                403
            );
        }
    }

    public function user_register(Request $request)
    {

        $validated = Validator::make($request->all(), [
            'full_name' => 'nullable|string|max:255',
            'user_type' => 'nullable|integer|in:1',
            'email' => [
                'required',
                'email',
                Rule::unique('users')->where(function ($query) {
                    return $query->where('user_type', 1);
                }),
            ],
            'password' => 'required',
        ], [
            'email.unique' => 'This email address is already registered. Please use a different one.',
            'email.required' => 'Email is required.',
            'email.email' => 'Please provide a valid email address.',
            'password.required' => 'Password is required.',
        ]);

        if ($validated->fails()) {
            return response([
                'message' => $validated->errors(),
                'status' => 'error',
            ], 200);
        }
        DB::beginTransaction();
        try {



            $user = User::create([
                'full_name' => $request->input('full_name', ''),
                'user_type' => 1,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                // 'phone' => $request->phone,
                // 'date_of_birth' => $request->date_of_birth,
                // 'address' => $request->address,
                // 'country_id' => $request->country_id,
                // 'language_id' => $request->language_id,
            ]);

            $token = $user->createToken($request->email)->plainTextToken;
            DB::commit();
            return response([
                'user' => $user,
                'token' => $token,
                'message' => 'Registration Success',
                'status' => 'success',
            ], 201);
        } catch (\Exception $e) {
            DB::rollback();
            return response(
                [
                    "message" => $e->getMessage(),
                    "status" => "error",
                ],
                403
            );
        }
    }

    public function user_update(Request $request, $id)
    {
        // Find user
        $user = User::find($id);

        if (!$user) {
            return response([
                'message' => 'User not found',
                'status'  => 'error'
            ], 404);
        }

        // Validation
        $validated = Validator::make($request->all(), [
            'email' => 'nullable|email|unique:users,email,' . $id,
            'password' => 'nullable|min:6',
            'full_name' => 'nullable|string|max:255',
            'phone' => 'nullable',
            'date_of_birth' => 'nullable|string',
            'address' => 'nullable|string',
            'country_id' => 'nullable|integer',
            'language_id' => 'nullable|integer',
        ]);

        if ($validated->fails()) {
            return response([
                'message' => $validated->errors(),
                'status' => 'error',
            ], 200);
        }

        DB::beginTransaction();

        try {

            // Update fields
            $user->full_name = $request->input('full_name', $user->full_name);
            $user->email = $request->input('email', $user->email);
            $user->phone = $request->input('phone', $user->phone);
            $user->date_of_birth = $request->input('date_of_birth', $user->date_of_birth);
            $user->address = $request->input('address', $user->address);
            $user->country_id = $request->input('country_id', $user->country_id);
            $user->language_id = $request->input('language_id', $user->language_id);

            // Update password only if provided
            if ($request->filled('password')) {
                $user->password = Hash::make($request->password);
            }

            $user->save();
            $user->syncRoles($request->roles);
            // $user->assignRole($request->roles);

            if($user->user_type == 2){
                $host = Host::where('user_id', $user->id)->first();
                if ($host) {

                    $host->country = $request->input('country', $user->country_id);
                    $host->save();
                }

            }

            DB::commit();

            return response([
                'user' => $user,
                'message' => 'User updated successfully',
                'status' => 'success',
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response([
                "message" => $e->getMessage(),
                "status" => "error",
            ], 403);
        }
    }


    public function host_register(Request $request)
    {
         $validator = Validator::make($request->all(), [
            'email' => [
                'required',
                'email',
                Rule::unique('users')->where(fn($query) => $query->where('user_type', 2)),
            ],
            'password'     => 'required|min:6',
            'continent_id' => 'nullable|exists:continents,id',
            'country_id'      => 'nullable|integer|exists:countries,id',
            'city'         => 'nullable|string|max:255',
            'user_type'    => 'nullable|integer|in:2',
        ], [
            'email.required' => 'Email is required.',
            'email.email'    => 'Please provide a valid email address.',
            'email.unique'   => 'This email address is already registered. Please use a different one.',
            'password.required' => 'Password is required.',
            'password.min'      => 'Password must be at least 6 characters long.',
            'continent_id.exists' => 'Selected continent is invalid.',
            'country_id.integer'      => 'Country ID must be an integer.',
            'country_id.max'         => 'Country ID cannot exceed 10.',
            'city.string'         => 'City must be a valid string.',
            'city.max'            => 'City cannot exceed 255 characters.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();

        try {

            // ✅ Create User
            $user = User::create([
                'first_name' => $request->input('first_name', ''),
                'last_name'  => $request->input('last_name', ''),
                'full_name'  => $request->input('first_name', '') . ' ' . $request->input('last_name', ''),
                'phone'      => $request->input('phone', ''),
                'user_type'  => 2,
                'email'      => $request->email,
                'password'   => Hash::make($request->password),
                'country_id' => $request->input('country_id', null),
            ]);

            $city = null;
            if ($request->filled('city')) {
                $city = City::firstOrCreate(
                    [
                        'name'       => $request->city,
                        'country_id' => $request->input('country_id', null),
                    ],
                    [
                        'status'     => 1,
                        'created_by'=> $user->id,
                    ]
                );
            }

            $host = Host::create([
                'user_id'          => $user->id,
                'company_name'     => $request->input('company_name', ''),
                'business_address' => $request->input('business_address', ''),
                'address'          => $request->input('address', ''),
                'city'             => $city?->name,
                'country'       => $request->input('country_id', null),
                'post_code'        => $request->input('post_code', ''),
                'website'          => $request->input('website', ''),
                'photo_path'       => $request->input('photo_path', ''),
                'verify_status'    => 0,
            ]);
            Mail::to($host->user->email)->send(new HostCreationMail($host));

            $token = $user->createToken($user->email)->plainTextToken;

            $adminEmail = 'info@hausly.com';
            $emailBody = "New Host Registration\n\n" .
                "Name: {$user->first_name} {$user->last_name}\n" .
                "Email: {$user->email}\n" .
                "Phone: {$user->phone}\n" .
                "Company: {$host->company_name}\n" .
                "Country: {$host->country}\n" .
                "City: {$host->city}\n" .
                "Address: {$host->address}\n" .
                "Website: {$host->website}\n";

            try {
               
                config([
                    'mail.mailers.admin_smtp' => [
                        'transport' => 'smtp',
                        'host' => 'mail.hausly.com',
                        'port' => 587,
                        'encryption' => 'ssl',
                        'username' => 'info@hausly.com',
                        'password' => 'c31p)fu35)4e',
                    ],
                ]);

                Mail::mailer('admin_smtp')->raw($emailBody, function ($mail) use ($user, $adminEmail) {
                    $mail->to($adminEmail)
                         ->cc('milanaciltd@gmail.com')
                        ->from('info@hausly.com', 'Hausly Admin')
                        ->subject('New Host Registration: ' . $user->email)
                        ->replyTo($user->email, $user->first_name . ' ' . $user->last_name);
                });
                Log::info('Host registration email sent to: ' . $adminEmail);
            } catch (\Exception $mailException) {
                Log::error('Host registration email failed: ' . $mailException->getMessage());
            }


            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Registration successful',
                'user'    => $user,
                'host'    => $host,
                'token'   => $token,
            ], 201);

        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateHostProfile(Request $request)
    {
        // Retrieve the User by user_id
        $user = User::find($request->user_id);

        // If the user doesn't exist, return an error
        if (!$user) {
            return response()->json([
                'status'  => 'error',
                'message' => 'User not found',
            ], 404);
        }

        // Validate the incoming request
        $validated = Validator::make($request->all(), [
            'company_name'      => 'nullable|string|max:255',
            'business_address'  => 'nullable|string',
            'address'           => 'nullable|string',
            'city'              => 'nullable|string|max:150',
            'country_id'      => 'nullable|exists:countries,id',
            'continent_id'      => 'nullable|exists:continents,id',
            'post_code'         => 'nullable|string|max:20',
            'website'           => 'nullable|url|max:255',
            'photo'             => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        // If validation fails, return an error response
        if ($validated->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => $validated->errors(),
            ], 422);
        }

        DB::beginTransaction();

        try {
            // Check if the Host profile exists for the user
            $host = Host::where('user_id', $user->id)->first();
            $isNewHost = !$host; // Track if this is a new host

            // Prepare data to save
            $hostData = [
                'company_name'     => $request->company_name,
                'business_address' => $request->business_address,
                'address'          => $request->address,
                'city'             => $request->city,
                'country'          => $request->country_id,
                'post_code'        => $request->post_code,
                'website'          => $request->website,
            ];

            // If Host doesn't exist, create a new Host profile
            if ($isNewHost) {
                $hostData['user_id'] = $user->id;
                $host = Host::create($hostData);
            } else {
                // If Host exists, update the Host profile
                $host->update($hostData);
            }

            // ===============================
            // 📷 Photo Upload Handling
            // ===============================
            if ($request->hasFile('photo')) {
                // Delete the old photo if it exists
                if ($host->photo_path && Storage::disk('public')->exists($host->photo_path)) {
                    Storage::disk('public')->delete($host->photo_path);
                }

                // Store the new photo and update the path
                $photoPath = $request->file('photo')->store('host/photos', 'public');
                $host->photo_path = $photoPath;
                $host->save();
            }

            if ($request->city) {
                $city = City::firstOrCreate([
                    'name' => $request->city,
                    'country_id' =>$request->country_id

                ], [
                    'status' => 1,
                    'created_by' => $user->id,
                ]);
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => $isNewHost ? 'Host profile created successfully' : 'Host profile updated successfully',
                'data'    => $host->fresh(), // Refresh to get latest data
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }






    public function login(Request $request)
    {

        $validated = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validated->fails()) {
            return response([
                'message' => $validated->errors(),
                'status' => 'error',
            ], 422);
        }

        $user = User::where('email', $request->email)->where('status', 1)->first();

        if ($user && Hash::check($request->password, $user->password)) {
            if ($user->user_type == "3") {

                $user->load('roles.permissions', 'permissions');
                

                $allPermissions = $user->roles
                    ->pluck('permissions')
                    ->flatten()
                    ->merge($user->permissions)
                    ->unique('id')
                    ->map(function ($permission) {
                        return [
                            'id'   => $permission->id,
                            'name' => $permission->name,
                        ];
                    })
                    ->values();

                $user->all_permissions = $allPermissions;

                $token = $user->createToken($request->email)->plainTextToken;
                return response([
                    'user' => $user,
                    'token' => $token,
                    'message' => 'Login Success',
                    'status' => 'success',
                ], 200);
            } else {
                return response([
                    'message' => 'Access denied: only Admins are allowed to perform this action.',
                    'status' => 'error',
                ], 403);
            }
        }
        return response([
            'message' => 'The Provided Credentials are incorrect',
            'status' => 'error',
        ], 401);
    }
    public function user_login(Request $request)
    {

        $validated = Validator::make($request->all(), [
            'user_type' => 'required|integer|in:1,2',
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validated->fails()) {
            return response([
                'message' => $validated->errors(),
                'status' => 'error',
            ], 422);
        }

        $user = User::where('email', $request->email)->where('user_type', $request->user_type)->first();
        // $user = User::where('email', $request->email)->where('status', 1)->first();

        if ($user && Hash::check($request->password, $user->password)) {
          
            if ($user->user_type == "1" || $user->user_type == "2") {
                $token = $user->createToken($request->email)->plainTextToken;
				//dd($token);
                //adding if exits
                
                if ($user->user_type == "2") {
                    $host_verify_status = Host::where('user_id', $user->id)->value('verify_status');
                    $user->host_verify_status = $host_verify_status;
                     if($host_verify_status == 0){
                        return response([
                            'message' => 'Your host account is not verified yet. Please wait for verification.',
                            'status' => 'error',
                        ], 403);
                    }
                }

                return response([
                    'user' => $user,
                    'type' => $user->user_type == "1" ? 'regular_user' : 'host_user',
                    'token' => $token,
                    'message' => 'Login Success',
                    'status' => 'success',
                ], 200);
            } else {
                return response([
                    'message' => 'Access denied: only regular users are allowed to perform this action.',
                    'status' => 'error',
                ], 403);
            }
        }
        return response([
            'message' => 'The Provided Credentials are incorrect',
            'status' => 'error',
        ], 401);
    }

    public function logout()
    {
        auth()->user()->tokens()->delete();
        return response([
            'message' => 'Logout Success',
            'status' => 'success',
        ], 200);
    }

    public function logged_user()
    {

        try {
            $role = null;
            $permissions = null;
            $loggeduser = auth()->user();
            $extraPermission = collect(auth()->user()->permissions)->pluck(
                "name"
            );

            if (isset(auth()->user()->roles[0])) {
                $roleID = auth()->user()->roles[0]->id;
                $role = Role::find($roleID);

                $rolePermissions = Permission::join(
                    "role_has_permissions",
                    "role_has_permissions.permission_id",
                    "=",
                    "permissions.id"
                )
                    ->whereIn(
                        "role_has_permissions.role_id",
                        auth()
                            ->user()
                            ->roles->pluck("id")
                    )
                    ->get();

                $permissionsList = collect($rolePermissions)->pluck("name");
                $permissionsList = $permissionsList
                    ->merge($extraPermission)
                    ->unique();
            }
            return response(
                [
                    "user" => $loggeduser,
                    "Permissions List" => $permissionsList,
                    "message" => "Logged User Data",
                    "status" => "success",
                ],
                200
            );
        } catch (\Exception $e) {
            return response(
                [
                    "message" => $e->getMessage(),
                    "status" => "error",
                ],
                403
            );
        }
    }

    public function change_password(Request $request)
    {
        $request->validate([
            'password' => 'required',
        ]);
        $loggeduser = auth()->user();
        $loggeduser->password = Hash::make($request->password);
        $loggeduser->update();
        return response([
            'message' => 'Password Changed Successfully',
            'status' => 'success',
        ], 200);
    }
    public function passwordChange(Request $request, $id)
    {
        User::where('id', $id)->update(['password' => Hash::make($request->new_password)]);
        return response([
            'message' => 'Password Changed Successfully',
            'status' => 'success',
        ], 200);
    }

    public function role_list()
    {
        $roles = Role::pluck('name', 'id')->all();
        return response([
            'roles' => $roles,
            'message' => 'All Role List',
            'status' => 'success',
        ], 200);
    }

    public function role_wise_user()
    {
        $data = DB::table('users as user')
            ->select('user.id as user_id', 'user.email', 'user.name', 'r.name as role_name')
            ->join('model_has_roles as mhr', 'user.id', '=', 'mhr.model_id')
            ->join('roles as r', 'mhr.role_id', '=', 'r.id')
            ->get();

        $roles = collect($data)->groupBy('role_name');

        return response([
            'roles' => $roles,
            'message' => 'Role Wise User List',
            'status' => 'success',
        ], 200);
    }

    public function permission_list()
    {
        $permission = Permission::select('name', 'id')->get();
        return response([
            'permission' => $permission,
            'message' => 'All Permission List',
            'status' => 'success',
        ], 200);
    }

    public function user_list(Request $request)
    {
        $search  = $request->search;
        $perpage = $request->per_page ?? 10;

        $query = User::with(['roles.permissions', 'permissions'])
                    ->where('user_type', 3);

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        $users = $query->paginate($perpage);

        $users->getCollection()->transform(function ($data) {

            $rolePermissions = $data->roles->flatMap(function ($role) {
                return $role->permissions;
            });

            $directPermissions = $data->permissions;

            $data->all_permissions = $rolePermissions
                                        ->merge($directPermissions)
                                        ->unique('id')
                                        ->values();

            return $data;
        });

        return response()->json([
            'users'   => $users,
            'message' => 'All User List',
            'status'  => 'success'
        ], 200);
    }

    public function all_user_list()
    {
        $userList = User::get();

        return response([
            'users' => $userList,
            'message' => 'All User List',
            'status' => 'success'
        ], 200);
    }

    public function user_edit(String $id)
    {
        try {
            $userList = User::find($id);
            if ($userList) {
                $userList->roles;
                $userList->permissions;


                $rolePermissions = $userList->roles->flatMap(function ($role) {
                    return $role->permissions;
                });

                $directPermissions = $userList->permissions;

                $allPermissions = $rolePermissions->merge($directPermissions)->unique('id')->values();

                $userList->all_permissions = $allPermissions;

                return response([
                    'user_info' => $userList,
                    'message' => 'User Edit Info',
                    'status' => 'success',
                ], 200);
            }
            return response([
                'message' => 'User ID Not Exist!',
                'status' => 'success',
            ], 200);
        } catch (\Exception $e) {
            return response(
                [
                    "message" => $e->getMessage(),
                    "status" => "error",
                ],
                403
            );
        }
    }


    public function changePassword(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'current_password'          => 'required',
            'new_password'              => 'required|min:6|confirmed',
        ]);

        if ($validated->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => $validated->errors(),
            ], 200);
        }

        $user = auth()->user();
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Current password is incorrect',
            ], 403);
        }
        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Password changed successfully',
        ], 200);
    }

    // public function user_update(Request $request, String $id)
    // {

    //     $validated = Validator::make($request->all(), [
    //         "name" => "required",
    //         "email" => "required|email|unique:users,email," . $id,
    //     ]);

    //     if ($validated->fails()) {
    //         return response(
    //             [
    //                 "message" => $validated->errors(),
    //                 "status" => "error",
    //             ],
    //             403
    //         );
    //     }

    //     DB::beginTransaction();
    //     try {
    //         $user = User::find($id);
    //         if ($user) {
    //             $user->update([
    //                 "name" => $request->name,
    //                 "email" => $request->email,
    //                 "status" => $request->status,
    //                 "user_type" => 3,
    //             ]);

    //             $user->syncRoles($request->roles);
    //             DB::commit();
    //             return response(
    //                 [
    //                     "user" => $user,
    //                     "message" => "User Update successfully",
    //                     "status" => "success",
    //                 ],
    //                 201
    //             );
    //         }
    //         return response(
    //             [
    //                 "message" => "User Not Found",
    //                 "status" => "error",
    //             ],
    //             403
    //         );
    //     } catch (\Exception $e) {
    //         DB::rollback();
    //         return response(
    //             [
    //                 "message" => $e->getMessage(),
    //                 "status" => "error",
    //             ],
    //             403
    //         );
    //     }
    // }

    public function assign_permission(Request $request, $id)
    {
        // $validated = Validator::make($request->all(), [
        //     "permissions" => "required",
        // ]);

        // if ($validated->fails()) {
        //     return response(
        //         [
        //             "message" => $validated->errors(),
        //             "status" => "error",
        //         ],
        //         403
        //     );
        // }

        DB::beginTransaction();
        try {
            $user = User::find($id);
            if ($user) {
                $user->syncPermissions([]);
                $user->givePermissionTo($request->permissions);

                DB::commit();
                return response(
                    [
                        "permissions" => $request->permissions,
                        "message" => "Assign Permission Successfully",
                        "status" => "success",
                    ],
                    201
                );
            }
            return response(
                [
                    "message" => "User Not Found!",
                    "status" => "success",
                ],
                201
            );
        } catch (\Exception $e) {
            DB::rollback();
            return response(
                [
                    "message" => $e->getMessage(),
                    "status" => "error",
                ],
                403
            );
        }
    }

    public function show(string $id)
    {

        try {
            $result = User::find($id);
            $data['result'] = $result;
            $data['status'] = 'success';
            $data['message'] = "Data Get Successfully";

            return response()->json($data, 200);
        } catch (\Exception $e) {
            $data = [];
            $data['status'] = 'error';
            $data['message'] = $e->getMessage();
            return response()->json($data, 400);
        }
    }

    public function user_delete(String $id)
    {
        try {
            $user = User::find($id);
            if ($user) {


                $user->deleted_by = auth()->user()->id;
                $user->save();

                $user->delete();

                return response([
                    'message' => 'User deleted successfully',
                    'status' => 'Success',
                ], 200);
            }

            return response([
                'message' => 'User Not Found!',
                'status' => 'error',
            ], 200);
        } catch (\Exception $e) {
            return response(
                [
                    "message" => $e->getMessage(),
                    "status" => "error",
                ],
                403
            );
        }
    }

    public function search(Request $request)
    {
        $term = $request->term;
        $branchId = auth()->user()->branch_id;

        $users = User::where('branch_id', $branchId)
            ->where(function ($query) use ($term) {
                $query->where('name', 'LIKE', '%' . $term . '%')
                    ->orWhere('email', 'LIKE', '%' . $term . '%');
            })

            ->take(10)
            ->get();



        return $users;
    }
}
