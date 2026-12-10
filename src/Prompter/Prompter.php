<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Console\Prompter;

use Closure;
use Laravel\Prompts\FormBuilder;
use Laravel\Prompts\SelectPrompt;

use function Laravel\Prompts\form;

use Illuminate\Support\Collection;
use Symfony\Component\Console\Input\InputInterface;
use Simtabi\Laranail\Console\Prompter\Services\PromptService;
use Simtabi\Laranail\Console\Prompter\Exceptions\PrompterException;
use Simtabi\Laranail\Console\Prompter\Services\Components\ContextBuilderService;

/**
 * Class Prompter
 *
 * This class provides a fluent interface for chaining prompt method calls.
 *
 * @method static self text(string $label, string $placeholder = '', string $default = '', string|bool $required = false, mixed $validate = null, string $hint = '', ?Closure $transform = null)
 * @method static self textarea(string $label, string $placeholder = '', string $default = '', string|bool $required = false, mixed $validate = null, string $hint = '', int $rows = 5, ?Closure $transform = null)
 * @method static self password(string $label, string $placeholder = '', string|bool $required = false, mixed $validate = null, string $hint = '', ?Closure $transform = null)
 * @method static self select(string $label, Collection|array $options, string|int|null $default = null, int $scroll = 5, mixed $validate = null, string $hint = '', string|bool $required = true, ?Closure $transform = null, Closure|string $info = '')
 * @method static self multiselect(string $label, Collection|array $options, Collection|array $default = [], int $scroll = 5, string|bool $required = false, mixed $validate = null, string $hint = 'Use the space bar to select options.', ?Closure $transform = null, Closure|string $info = '')
 * @method static self confirm(string $label, bool $default = true, string $yes = 'Yes', string $no = 'No', string|bool $required = false, mixed $validate = null, string $hint = '', ?Closure $transform = null)
 * @method static self pause(string $message = 'Press enter to continue...')
 * @method static self suggest(string $label, Collection|Closure|array $options, string $placeholder = '', string $default = '', int $scroll = 5, string|bool $required = false, mixed $validate = null, string $hint = '', ?Closure $transform = null, Closure|string $info = '')
 * @method static self search(string $label, Closure $options, string $placeholder = '', int $scroll = 5, mixed $validate = null, string $hint = '', string|bool $required = true, ?Closure $transform = null, Closure|string $info = '')
 * @method static self multisearch(string $label, Closure $options, string $placeholder = '', int $scroll = 5, string|bool $required = false, mixed $validate = null, string $hint = 'Use the space bar to select options.', ?Closure $transform = null, Closure|string $info = '')
 * @method static self spin(Closure $callback, string $message = '')
 * @method static self table(Collection|array $headers = [], Collection|array|null $rows = null)
 * @method static self progress(string $label, iterable|int $steps, ?Closure $callback = null, string $hint = '')
 * @method static self number(string $label, string $placeholder = '', string $default = '', string|bool $required = false, mixed $validate = null, string $hint = '', ?int $min = null, ?int $max = null, ?int $step = null)
 * @method static self autocomplete(string $label, Collection|Closure|array $options = [], string $placeholder = '', string $default = '', string|bool $required = false, mixed $validate = null, string $hint = '', ?Closure $transform = null)
 * @method static self clear()
 * @method static self note(string $message, ?string $type = null)
 * @method static self info(string $message)
 * @method static self warning(string $message)
 * @method static self error(string $message)
 * @method static self alert(string $message)
 * @method static self intro(string $message)
 * @method static self outro(string $message)
 * @method static self title(string $title)
 * @method static self notify(string $title, string $body = '', string $subtitle = '', string $sound = '', string $icon = '')
 * @method static self task(string $label, Closure $callback, ?int $limit = null, bool $keepSummary = false, ?string $subLabel = null)
 * @method static self datatable(Collection|array $headers = [], Collection|array|null $rows = null, int $scroll = 10, string $label = '', string $hint = '', string|bool $required = false, mixed $validate = null, ?Closure $transform = null, ?Closure $filter = null)
 * @method static self grid(Collection|array $items = [], ?int $maxWidth = null)
 * @method static self stream()
 * @method FormBuilder form()
 */
class Prompter
{
    protected PromptService $promptManager;

    protected mixed $result = null;

    /**
     * Prompter constructor.
     */
    private function __construct()
    {
        $this->promptManager = new PromptService;
    }

    /**
     * Magic method to dynamically call prompt methods.
     *
     * @param string $method The name of the method.
     * @param array $arguments The arguments to pass to the method.
     *
     * @throws PrompterException If the method does not exist.
     */
    public function __call(string $method, array $arguments): self
    {
        // has() resolves any laravel/prompts helper (prompts + context output:
        // number/clear/datatable/grid/task/note/…), so the wrapper exposes the
        // whole prompts API and auto-tracks new helpers upstream adds.
        if ($this->promptManager->has($method)) {
            $this->result = $this->promptManager->$method(...$arguments);

            return $this;
        }

        throw PrompterException::triggerErrorMessage('method_does_not_exist', ['method' => $method, 'class' => static::class]);
    }

    /**
     * Magic static method to dynamically call prompt methods.
     *
     * @param string $method The name of the method.
     * @param array $arguments The arguments to pass to the method.
     *
     * @throws PrompterException If the method does not exist.
     */
    public static function __callStatic(string $method, array $arguments): self
    {
        return self::create()->__call($method, $arguments);
    }

    /**
     * Create a fresh Prompter: each fluent chain gets its own $result, so
     * sequential/concurrent (e.g. Octane) callers never clobber one another's
     * last value.
     */
    public static function create(): self
    {
        return new self;
    }

    /**
     * Whether a prompt asked now can reach a person.
     *
     * - Not when `$input` is non-interactive: `--no-interaction`, or Symfony found
     *   no terminal on stdin.
     * - Yes when prompts are answered through Laravel's question-helper fallback,
     *   which `Illuminate\Console\Command` turns on for Windows and under the test
     *   harness. Laravel registers that fallback for every prompt together, so
     *   `SelectPrompt` answers for all of them.
     * - Otherwise only when stdin is a terminal. That is the check laravel/prompts
     *   makes before it stops asking and returns each prompt's default instead, so a
     *   prompt with no usable default fails with "Required.".
     *
     * Ask this before a loop of prompts, and fail with a message naming the
     * non-interactive alternative when it is false.
     */
    public static function canPrompt(?InputInterface $input = null): bool
    {
        if ($input instanceof InputInterface && ! $input->isInteractive()) {
            return false;
        }

        if (SelectPrompt::shouldFallback()) {
            return true;
        }

        return defined('STDIN') && stream_isatty(STDIN);
    }

    /**
     * Provides access to context-related methods.
     */
    public function context(): ContextBuilderService
    {
        return $this->promptManager->context();
    }

    /**
     * Get the result of the last prompt.
     */
    public function getResult(): mixed
    {
        return $this->result;
    }

    /**
     * Get the PromptManager instance.
     */
    public function getPrompts(): PromptService
    {
        return $this->promptManager;
    }

    /**
     * Return the form builder (special-cased: returns the builder, not $this).
     */
    public function form(): FormBuilder
    {
        return form();
    }
}
