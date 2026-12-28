<?php

namespace Modules\AdminMailServer\Livewire;

use Illuminate\Contracts\View\View;
use App\Notifications\WelcomeNewUserNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\AdminMailServer\Support\MailServerConfigurator;
use Modules\AdminSettings\Support\OptionStore;
use Throwable;

#[Title('Mail Server')]
class MailServerSettings extends Component
{
    protected OptionStore $options;

    public string $mail_protocol = 'log';

    public string $mail_sender_email = '';

    public string $mail_sender_name = '';

    public string $smtp_server = '';

    public string $smtp_username = '';

    public string $smtp_password = '';

    public string $smtp_port = '587';

    public string $smtp_encryption = 'tls';

    public string $mail_timeout = '30';

    public string $mail_ehlo_domain = '';

    public string $sendmail_path = '/usr/sbin/sendmail -bs -i';

    public string $test_email = '';

    public ?string $testStatus = null;

    public ?string $testMessage = null;

    public function boot(OptionStore $options): void
    {
        $this->options = $options;
    }

    public function mount(): void
    {
        foreach (MailServerConfigurator::fromOptions($this->options) as $key => $value) {
            $this->{$key} = (string) $value;
        }

        $this->mail_protocol = MailServerConfigurator::normalizeTransport($this->mail_protocol);
        $this->smtp_encryption = $this->normalizeEncryptionForState($this->smtp_encryption);
    }

    public function save(): void
    {
        $this->trimInput();

        $validated = $this->validate($this->rules(), $this->messages());

        foreach ($this->persistableKeys() as $key) {
            $this->options->set($key, $validated[$key]);
        }

        MailServerConfigurator::apply($this->currentState());

        $this->testStatus = null;
        $this->testMessage = null;

        $this->dispatch('settings-saved');
    }

    public function sendTestEmail(): void
    {
        $this->trimInput();
        $this->test_email = trim($this->test_email);

        $validated = $this->validate(array_merge($this->rules(), [
            'test_email' => ['required', 'email:rfc', 'max:255'],
        ]), $this->messages());

        MailServerConfigurator::apply($this->currentState());

        try {
            $recipient = (string) $validated['test_email'];
            $displayName = trim((string) (Auth::user()?->name ?? ''));
            if ($displayName === '') {
                $displayName = str($recipient)->before('@')->replace(['.', '_', '-'], ' ')->title()->toString();
            }

            Notification::route('mail', $recipient)
                ->notify(new WelcomeNewUserNotification($displayName));

            $this->testStatus = 'success';
            $this->testMessage = $this->mail_protocol === 'log'
                ? __('Welcome email preview written to the log mailer. Check your mail log channel for the rendered message.')
                : __('Welcome email sent to :email using the current configuration.', ['email' => $recipient]);
        } catch (Throwable $exception) {
            $this->testStatus = 'danger';
            $this->testMessage = str($exception->getMessage())->squish()->limit(280)->toString();
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        $isSmtp = $this->mail_protocol === 'smtp';
        $isSendmail = $this->mail_protocol === 'sendmail';

        return [
            'mail_protocol' => ['required', 'in:smtp,sendmail,log'],
            'mail_sender_email' => ['required', 'email:rfc', 'max:255'],
            'mail_sender_name' => ['required', 'string', 'min:2', 'max:255', 'not_regex:/[\r\n<>"]/'],
            'smtp_server' => array_merge(
                [Rule::requiredIf($isSmtp), 'nullable', 'string', 'max:255'],
                $isSmtp ? [$this->hostRule()] : [],
            ),
            'smtp_username' => [Rule::requiredIf($isSmtp), 'nullable', 'string', 'max:255', 'not_regex:/[\r\n]/'],
            'smtp_password' => ['nullable', 'string', 'max:255', 'not_regex:/[\r\n]/'],
            'smtp_port' => [Rule::requiredIf($isSmtp), 'nullable', 'integer', 'between:1,65535'],
            'smtp_encryption' => ['required', 'in:none,tls,ssl'],
            'mail_timeout' => ['nullable', 'integer', 'min:5', 'max:120'],
            'mail_ehlo_domain' => array_merge(
                ['nullable', 'string', 'max:255'],
                $isSmtp ? [$this->hostRule()] : [],
            ),
            'sendmail_path' => array_merge(
                [Rule::requiredIf($isSendmail), 'nullable', 'string', 'max:255'],
                $isSendmail ? ['regex:/^\/[A-Za-z0-9_.\/\-]+(?:\s+-[A-Za-z]+)*$/'] : [],
            ),
        ];
    }

    protected function messages(): array
    {
        return [
            'mail_sender_name.not_regex' => __('The sender name may not contain line breaks, quotes, or angle brackets.'),
            'smtp_username.not_regex' => __('The SMTP username may not contain line breaks.'),
            'smtp_password.not_regex' => __('The SMTP password may not contain line breaks.'),
            'sendmail_path.regex' => __('Enter an absolute sendmail path followed only by flags, e.g. /usr/sbin/sendmail -bs -i.'),
            'smtp_port.between' => __('The SMTP port must be between 1 and 65535.'),
        ];
    }

    protected function hostRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            $value = (string) $value;

            if ($value === '') {
                return;
            }

            $isIp = filter_var(trim($value, '[]'), FILTER_VALIDATE_IP) !== false;
            $isHostname = (bool) preg_match('/^(?=.{1,253}$)(?:[A-Za-z0-9](?:[A-Za-z0-9\-]{0,61}[A-Za-z0-9])?\.)*[A-Za-z0-9](?:[A-Za-z0-9\-]{0,61}[A-Za-z0-9])?$/', $value);

            if (! $isIp && ! $isHostname) {
                $fail(__('Enter a valid hostname or IP address (without http:// or a port).'));
            }
        };
    }

    /**
     * @return array<int, string>
     */
    protected function persistableKeys(): array
    {
        return [
            'mail_protocol',
            'mail_sender_email',
            'mail_sender_name',
            'smtp_server',
            'smtp_username',
            'smtp_password',
            'smtp_port',
            'smtp_encryption',
            'mail_timeout',
            'mail_ehlo_domain',
            'sendmail_path',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function currentState(): array
    {
        return [
            'mail_protocol' => $this->mail_protocol,
            'mail_sender_email' => $this->mail_sender_email,
            'mail_sender_name' => $this->mail_sender_name,
            'smtp_server' => $this->smtp_server,
            'smtp_username' => $this->smtp_username,
            'smtp_password' => $this->smtp_password,
            'smtp_port' => $this->smtp_port,
            'smtp_encryption' => $this->smtp_encryption,
            'mail_timeout' => $this->mail_timeout,
            'mail_ehlo_domain' => $this->mail_ehlo_domain,
            'sendmail_path' => $this->sendmail_path,
        ];
    }

    protected function trimInput(): void
    {
        foreach (['mail_sender_email', 'mail_sender_name', 'smtp_server', 'smtp_username', 'smtp_port', 'mail_timeout', 'mail_ehlo_domain', 'sendmail_path'] as $field) {
            $this->{$field} = trim($this->{$field});
        }
    }

    protected function normalizeEncryptionForState(string $scheme): string
    {
        $normalized = MailServerConfigurator::normalizeScheme($scheme);

        return $normalized ?? 'none';
    }

    /**
     * @return array<int, array{value:string,label:string,description:string}>
     */
    protected function transportOptions(): array
    {
        return [
            ['value' => 'smtp', 'label' => 'SMTP', 'description' => 'Best fit for production SaaS delivery through external transactional providers.'],
            ['value' => 'sendmail', 'label' => 'Sendmail', 'description' => 'Use the server sendmail / PHP mail stack when SMTP is not available.'],
            ['value' => 'log', 'label' => 'Log only', 'description' => 'Do not deliver externally. Useful for local development and diagnostics.'],
        ];
    }

    /**
     * @return array<int, array{value:string,label:string}>
     */
    protected function encryptionOptions(): array
    {
        return [
            ['value' => 'none', 'label' => 'None'],
            ['value' => 'tls', 'label' => 'TLS'],
            ['value' => 'ssl', 'label' => 'SSL'],
        ];
    }

    public function render(): View
    {
        return view('adminmailserver::index', [
            'transportOptions' => $this->transportOptions(),
            'encryptionOptions' => $this->encryptionOptions(),
            'effectiveTransport' => strtoupper($this->mail_protocol),
            'effectiveSender' => trim(sprintf('%s <%s>', $this->mail_sender_name, $this->mail_sender_email)),
        ])->layout(theme_view('layouts.app', 'app'), [
            'title' => __('Mail Server'),
        ]);
    }
}
