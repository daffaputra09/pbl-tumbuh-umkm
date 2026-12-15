<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessType;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BusinessProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $business = Business::where('user_id', $request->user()->id)->first();
        $this->authorizeOwnProfile($business);

        return view('umkm.profil', [
            'business' => $business,
            'businessTypes' => $this->businessTypeOptions(),
            'dusunList' => Business::DUSUN_LIST,
            'mode' => 'self',
            'defaultEmail' => $request->user()->email,
        ]);
    }

    public function save(Request $request): JsonResponse
    {
        $validated = $request->validate($this->rules(), $this->messages());
        $business = Business::where('user_id', $request->user()->id)->first();
        $this->authorizeOwnProfile($business);

        $attributes = [
            ...$validated,
            'created_by' => $business ? $business->created_by : $request->user()->id,
        ];

        if ($business && $validated['hamlet'] === Business::DUSUN_LAINNYA && ! empty($business->hamlet) && ! in_array($business->hamlet, Business::DUSUN_LIST, true)) {
            $attributes['hamlet'] = $business->hamlet;
        }

        if ($business === null || empty($business->verification_status)) {
            $attributes['verification_status'] = Business::STATUS_PENDING;
            $attributes['verified_by'] = null;
            $attributes['verified_at'] = null;
        } elseif ($business->verification_status === Business::STATUS_NEEDS_REVISION) {
            $attributes['verification_status'] = Business::STATUS_PENDING;
            $attributes['verified_by'] = null;
            $attributes['verified_at'] = null;
        }

        $business = Business::updateOrCreate(
            ['user_id' => $request->user()->id],
            $attributes,
        );

        return response()->json($business, 200);
    }

    public function officerEdit(): View
    {
        Gate::authorize('create', Business::class);

        return view('petugas.umkm.pendataan-umkm', [
            'business' => null,
            'businessTypes' => $this->businessTypeOptions(),
            'dusunList' => Business::DUSUN_LIST,
            'mode' => 'officer',
        ]);
    }

    public function officerSave(Request $request): JsonResponse
    {
        Gate::authorize('create', Business::class);

        $validated = $request->validate([
            ...$this->rules(),
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8'],
        ], $this->messages());

        $password = $validated['password'];
        unset($validated['password']);

        $business = DB::transaction(function () use ($validated, $password, $request): Business {
            $user = User::create([
                'name' => $validated['owner_name'],
                'email' => $validated['email'],
                'password' => Hash::make($password),
                'role' => User::ROLE_BUSINESS_OWNER,
                'phone' => $validated['phone'],
                'is_active' => true,
            ]);

            return Business::create([
                ...$validated,
                'user_id' => $user->id,
                'created_by' => $request->user()->id,
            ]);
        });

        return response()->json($business, 201);
    }

    private function authorizeOwnProfile(?Business $business): void
    {
        if ($business === null) {
            Gate::authorize('createOwn', Business::class);

            return;
        }

        Gate::authorize('update', $business);
    }

    private function rules(): array
    {
        return [
            'business_type_id' => ['required', 'integer', Rule::exists('business_types', 'id')->whereNull('deleted_at')],
            'business_name' => ['required', 'string', 'max:255'],
            'owner_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'address' => ['required', 'string'],
            'hamlet' => ['required', 'string', 'max:255'],
            'rt' => ['nullable', 'string', 'max:10'],
            'rw' => ['nullable', 'string', 'max:10'],
            'established_year' => ['required', 'integer', 'min:1900', 'max:'.date('Y')],
            'employee_count' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan email yang valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
        ];
    }

    private function businessTypeOptions()
    {
        return BusinessType::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
