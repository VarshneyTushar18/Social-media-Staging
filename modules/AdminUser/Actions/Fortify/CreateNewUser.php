<?php

namespace Modules\AdminUser\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Support\NamedEntityInput;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Modules\AdminPlans\Support\DefaultSignupPlanResolver;
use Modules\AppAffiliate\Support\AffiliateService;
use Modules\AdminUser\Concerns\ProfileValidationRules;
use Modules\AdminUser\Models\Agency;
use Modules\AdminUser\Models\User;
use Modules\AdminUser\Support\PersonalTeamProvisioner;
use Modules\AdminUser\Support\SignupAccountType;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(
        protected AffiliateService $affiliate,
        protected PersonalTeamProvisioner $personalTeamProvisioner,
        protected DefaultSignupPlanResolver $defaultSignupPlanResolver,
    ) {}

    public function create(array $input): User
    {
        if (($input['signup_account_type'] ?? null) === SignupAccountType::Agency) {
            $input['agency_name'] = NamedEntityInput::normalize((string) ($input['agency_name'] ?? ''));
        } else {
            unset($input['agency_name']);
        }

        $rules = [
            ...$this->profileRules(),
            'timezone' => ['required', 'string', 'timezone:all', Rule::in(timezone_options())],
            'accept_terms' => ['accepted'],
            'password' => $this->passwordRules(),
            'signup_account_type' => ['sometimes', 'string', Rule::in(SignupAccountType::values())],
            'agency_name' => [
                Rule::excludeIf(fn (): bool => ($input['signup_account_type'] ?? null) !== SignupAccountType::Agency),
                ...NamedEntityInput::rules(2, 100),
            ],
        ];

        Validator::make($input, $rules, NamedEntityInput::messages('agency_name', __('Agency name'), 2, 100))->validate();

        return DB::transaction(function () use ($input): User {
            $defaultSignupPlan = $this->defaultSignupPlanResolver->resolve();

            $user = User::create([
                'name' => $input['name'],
                'username' => strtolower($input['username']),
                'email' => $input['email'],
                'timezone' => $input['timezone'],
                'plan_id' => $defaultSignupPlan?->id,
                'plan_started_at' => $defaultSignupPlan ? now() : null,
                'plan_expires_at' => null,
                'signup_account_type' => SignupAccountType::isValid($input['signup_account_type'] ?? null)
                    ? (string) $input['signup_account_type']
                    : SignupAccountType::Agency,
                'referral_code' => $this->affiliate->generateReferralCode((string) $input['username']),
                'referred_by_user_id' => $this->affiliate->referredByUserIdFromSession(),
                'password' => $input['password'],
            ]);

            $this->affiliate->ensureProfile($user);

            $team = $this->personalTeamProvisioner->ensureForUser($user);

            $signupType = SignupAccountType::isValid($input['signup_account_type'] ?? null)
                ? (string) $input['signup_account_type']
                : SignupAccountType::Agency;
            $agencyName = trim((string) ($input['agency_name'] ?? ''));

            if (
                $signupType === SignupAccountType::Agency
                && $agencyName !== ''
                && Schema::hasTable('agencies')
            ) {
                try {
                    Agency::query()->create([
                        'name' => $agencyName,
                        'owner_user_id' => $user->id,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    //
                }
            }

            log_activity('auth.register', 'Registered a new account and default team.', [
                'causer_user_id' => $user->id,
                'subject' => $user,
                'area' => 'user',
                'metadata' => [
                    'username' => $user->username,
                    'team' => $team->name,
                    'plan' => $defaultSignupPlan?->name,
                    'signup_account_type' => $user->signup_account_type,
                ],
            ]);

            return $user;
        });
    }
}
