<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\EmployeeResource;
use App\Http\Resources\PayrollResource;
use App\Http\Resources\SalaryIncrementResource;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\Role;
use App\Models\SalaryIncrement;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Intervention\Image\Facades\Image as Image;

class EmployeeController extends Controller
{
    // define middleware

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        return EmployeeResource::collection(Employee::with('department', 'user')->latest()->paginate($request->perPage));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
       // dd($request->all());
        // validate request
        // $this->validate($request, [
        //     'name' => 'required',
        //     'department' => 'required',
        //     'designation' => 'required',
        //     'salary' => 'required',
        // ]);
        try {
            // generate code
            $code = 1;
            $lastEmployee = Employee::latest()->first();
            if ($lastEmployee) {
                $code = $lastEmployee->emp_id + 1;
            }

            // create a user if allowLogin is true
            if ($request->name == true) {
                // get role
                $user = User::create([
                    'name' => $request->name,
                    'email' => $request->email,
                    'password' => Hash::make($request->password),
                ]);
            }

            // create employee
            Employee::create([
                'name' => $request->name,
                'emp_id' => $code,
                'department_id' => $request->department_id,
                'designation' => $request->designation,
                'salary' => $request->salary,
                'commission' => $request->commission,
                'mobile_number' => $request->mobile_number,
                'birth_date' => $request->birth_date,
                'gender' => $request->gender,
                'blood_group' => $request->blood_group,
                'religion' => $request->religion,
                'appointment_date' => $request->appointment_date,
                'joining_date' => $request->joining_date,
                'address' => $request->address,
                'status' => $request->status,
                'user_id' => isset($user) ? $user->id : null,
            ]);

            return $this->responseWithSuccess('Employee added successfully');
        } catch (Exception $e) {
            return $this->responseWithError($e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($slug)
    {
       // dd($slug);
        try {
            $employee = Employee::with('department', 'user')->where('slug', $slug)->first();

            return new EmployeeResource($employee);
        } catch (Exception $e) {
            return $this->responseWithError($e->getMessage());
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $slug)
    {
        $employee = Employee::where('slug', $slug)->first();

        $userId = null;
        if (isset($employee->user)) {
            $user = $employee->user;
            $userId = $user->id;
        }

        // validate request
        // $this->validate($request, [
        //     'employeeName' => 'required|string|max:255',
        //     'department' => 'required',
        //     'designation' => 'required|string|max:255',
        //     'salary' => 'required|numeric',
        //     'commission' => 'nullable|numeric',
        //     'mobileNumber' => 'required|string|max:20',
        //     'birthDate' => 'required|date|date_format:Y-m-d|before:today',
        //     'appointmentDate' => 'required|date|date_format:Y-m-d',
        //     'joiningDate' => 'required|date|date_format:Y-m-d',
        //     'gender' => 'required|string',
        //     'bloodGroup' => 'nullable|string',
        //     'religion' => 'nullable|string',
        //     'address' => 'nullable|string|max:255',
        //     'email' => $request->allowLogin == true ? 'required|string|email|max:255|unique:users,email,'.$userId : 'nullable',
        //     'password' => ($request->allowLogin == true) && (isset($request->password) || empty($employee->user_id)) ? 'required|string|max:255|min:8' : 'nullable',
        //     'role' => $request->allowLogin == true ? 'required' : 'nullable',
        // ]);

        try {
            // get department
            $department = Department::where('id', $request->department_id)->first();
           // dd($department);

            // upload thumbnail and set the name
            // $imageName = $employee->image_path;
            // if ($request->image) {
            //     if ($imageName) {
            //         @unlink(public_path('images/employees/'.$imageName));
            //     }
            //     $imageName = time().'.'.explode('/', explode(':', substr($request->image, 0, strpos($request->image, ';')))[1])[1];
            //     Image::make($request->image)->save(public_path('images/employees/').$imageName);
            // }

            // operations for allow login
            if ($request->allowLogin == true) {
                // get role
             //   $role = Role::where('slug', $request->role['slug'])->first();
                if (isset($employee->user_id)) {
                    // update user login
                    $user = $employee->user;
                    $password = $user->password;
                    if (! empty($request->password)) {
                        $password = Hash::make($request->password);
                    }
                    $user->update([
                        'name' => $request->name,
                        'email' => $request->email,
                        'password' => $password,
                        'is_active' => 1,
                    ]);
                 //   $user->roles()->sync($role->id);
                   // $user->permissions()->sync($user->roles[0]->permissions);
                } else {
                    // store user login
                    $user = User::create([
                        'name' => $request->name,
                        'email' => $request->email,
                        'password' => Hash::make($request->password),
                        'account_role' => 0,
                    ]);
                 //   $user->roles()->attach($role->id);
                  //  $user->permissions()->attach($user->roles[0]->permissions);
                }
            } else {
                if (isset($employee->user)) {
                    $employee->user->update([
                        'is_active' => 0,
                    ]);
                 //   $employee->user->permissions()->detach($employee->user->roles[0]->permissions);
                }
            }
            // update employee
            $employee->update([
                'name' => $request->name,
                'department_id' => $department->id,
                'designation' => $request->designation,
                'salary' => $request->salary,
                'commission' => $request->commission,
                'mobile_number' => $request->mobile_number,
                'birth_date' => $request->birth_date,
                'gender' => $request->gender,
                'blood_group' => $request->blood_group,
                'religion' => $request->religion,
                'appointment_date' => $request->appointment_date,
                'joining_date' => $request->joining_date,
                'address' => $request->address,
                'status' => $request->status,
                'user_id' => isset($user) ? $user->id : null,
            ]);

            return $this->responseWithSuccess('Employee updated successfully');
        } catch (Exception $e) {
            return $this->responseWithError($e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($slug)
    {
        try {
            // Find the employee by slug
            $employee = Employee::where('slug', $slug)->first();

            // Check if the employee exists
            if (!$employee) {
                return $this->responseWithError('Employee not found');
            }

            // Find the user by employee's user_id
            $user = User::find($employee->user_id);

            // Delete the employee
            $employee->delete();

            // Check if the user exists before attempting to delete
            if ($user) {
                // Delete the user
                $user->delete();
            }

            return $this->responseWithSuccess('Employee deleted successfully');
        } catch (Exception $e) {
            return $this->responseWithError($e->getMessage());
        }
    }


    /**
     * search resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Resources\Json\AnonymousResourceCollection
     */
    public function search(Request $request)
    {
        $term = $request->term;
        $query = Employee::with('department');

        if ($request->startDate && $request->endDate) {
            $query = $query->whereBetween('joining_date', [$request->startDate, $request->endDate]);
        }

        $query->where(function ($query) use ($term) {
            $query->where('name', 'Like', '%'.$term.'%')
                ->orWhere('emp_id', 'Like', '%'.$term.'%')
                ->orWhere('designation', 'Like', '%'.$term.'%')
                ->orWhere('mobile_number', 'Like', '%'.$term.'%')
                ->orWhere('salary', 'Like', '%'.$term.'%')
                ->orWhereHas('department', function ($newQuery) use ($term) {
                    $newQuery->where('name', 'LIKE', '%'.$term.'%');
                });
        });

        return EmployeeResource::collection($query->latest()->paginate($request->perPage));
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function allEmployees()
    {
        $allEmployees = Employee::with('department')->where('status', 1)->latest()->get();

        return EmployeeResource::collection($allEmployees);
    }

    // return employee payroll
    public function employeePayroll(Request $request, $slug)
    {
        $employee = Employee::where('slug', $slug)->first();
        $allPayroll = Payroll::where('employee_id', $employee->id)->latest()->paginate($request->perPage);

        return PayrollResource::collection($allPayroll);
    }

    // search employee payroll
    public function searchEmployeePayroll(Request $request, $slug)
    {
        $term = $request->term;

        $employee = Employee::where('slug', $slug)->first();
        $allPayroll = Payroll::where('employee_id', $employee->id)->where(function ($query) use ($term) {
            $query->orWhere('salary_month', 'LIKE', '%'.$term.'%')
                ->orWhere('deduction_reason', 'LIKE', '%'.$term.'%')
                ->orWhereHas('payrollTransaction', function ($newQuery) use ($term) {
                    $newQuery->where('amount', 'LIKE', '%'.$term.'%')
                        ->orWhereHas('cashbookAccount', function ($newQuery) use ($term) {
                            $newQuery->where('account_number', 'LIKE', '%'.$term.'%');
                        });
                });
        })->latest()->paginate($request->perPage);

        return PayrollResource::collection($allPayroll);
    }

    // return employee salary incremetns
    public function employeeIncrements(Request $request, $slug)
    {
        $employee = Employee::where('slug', $slug)->first();
        $allIncrements = SalaryIncrement::with('employee')->where('empolyee_id', $employee->id)->latest()->paginate($request->perPage);

        return SalaryIncrementResource::collection($allIncrements);
    }

    // search employee salary incremetns
    public function searchEmployeeIncrements(Request $request, $slug)
    {
        $term = $request->term;

        $employee = Employee::where('slug', $slug)->first();
        $allIncrements = SalaryIncrement::with('employee')->where('empolyee_id', $employee->id)->where(function ($query) use ($term) {
            $query->orWhere('increment_amount', 'LIKE', '%'.$term.'%')
                ->orWhereHas('employee', function ($newQuery) use ($term) {
                    $newQuery->where('name', 'LIKE', '%'.$term.'%')
                        ->orWhere('name', 'LIKE', '%'.$term.'%')
                        ->orWhere('emp_id', 'LIKE', '%'.$term.'%')
                        ->orWhere('designation', 'LIKE', '%'.$term.'%')
                        ->orWhere('salary', 'LIKE', '%'.$term.'%');
                });
        })->latest()->paginate($request->perPage);

        return SalaryIncrementResource::collection($allIncrements);
    }

    private function responseWithSuccess($message)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
        ]);
    }

    // Method to return an error response
    private function responseWithError($message)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ]);
    }
}
