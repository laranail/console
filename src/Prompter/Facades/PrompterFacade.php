<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Console\Prompter\Facades;

use Closure;
use Laravel\Prompts\FormBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Simtabi\Laranail\Console\Prompter\Prompter;
use Simtabi\Laranail\Console\Prompter\Services\Components\ContextBuilderService;

/**
 * Class PrompterFacade
 *
 * This class provides a fluent interface for chaining prompt method calls.
 *
 * @api Stable public entry point for the Prompter (SemVer-covered).
 *
 * @method static Prompter text(string $label, string $placeholder = '', string $default = '', string|bool $required = false, mixed $validate = null, string $hint = '', ?Closure $transform = null)
 * @method static Prompter textarea(string $label, string $placeholder = '', string $default = '', string|bool $required = false, mixed $validate = null, string $hint = '', int $rows = 5, ?Closure $transform = null)
 * @method static Prompter password(string $label, string $placeholder = '', string|bool $required = false, mixed $validate = null, string $hint = '', ?Closure $transform = null)
 * @method static Prompter select(string $label, Collection|array $options, string|int|null $default = null, int $scroll = 5, mixed $validate = null, string $hint = '', string|bool $required = true, ?Closure $transform = null, Closure|string $info = '')
 * @method static Prompter multiselect(string $label, Collection|array $options, Collection|array $default = [], int $scroll = 5, string|bool $required = false, mixed $validate = null, string $hint = 'Use the space bar to select options.', ?Closure $transform = null, Closure|string $info = '')
 * @method static Prompter confirm(string $label, bool $default = true, string $yes = 'Yes', string $no = 'No', string|bool $required = false, mixed $validate = null, string $hint = '', ?Closure $transform = null)
 * @method static Prompter pause(string $message = 'Press enter to continue...')
 * @method static Prompter suggest(string $label, Collection|Closure|array $options, string $placeholder = '', string $default = '', int $scroll = 5, string|bool $required = false, mixed $validate = null, string $hint = '', ?Closure $transform = null, Closure|string $info = '')
 * @method static Prompter search(string $label, Closure $options, string $placeholder = '', int $scroll = 5, mixed $validate = null, string $hint = '', string|bool $required = true, ?Closure $transform = null, Closure|string $info = '')
 * @method static Prompter multisearch(string $label, Closure $options, string $placeholder = '', int $scroll = 5, string|bool $required = false, mixed $validate = null, string $hint = 'Use the space bar to select options.', ?Closure $transform = null, Closure|string $info = '')
 * @method static Prompter spin(Closure $callback, string $message = '')
 * @method static Prompter note(string $message, ?string $type = null)
 * @method static FormBuilder form()
 * @method static ContextBuilderService context()
 * @method static Prompter error(string $message)
 * @method static Prompter warning(string $message)
 * @method static Prompter alert(string $message)
 * @method static Prompter info(string $message)
 * @method static Prompter intro(string $message)
 * @method static Prompter outro(string $message)
 * @method static Prompter table(Collection|array $headers = [], Collection|array|null $rows = null)
 * @method static Prompter progress(string $label, iterable|int $steps, ?Closure $callback = null, string $hint = '')
 * @method static Prompter number(string $label, string $placeholder = '', string $default = '', string|bool $required = false, mixed $validate = null, string $hint = '', ?int $min = null, ?int $max = null, ?int $step = null)
 * @method static Prompter autocomplete(string $label, Collection|Closure|array $options = [], string $placeholder = '', string $default = '', string|bool $required = false, mixed $validate = null, string $hint = '', ?Closure $transform = null)
 * @method static Prompter clear()
 * @method static Prompter title(string $title)
 * @method static Prompter notify(string $title, string $body = '', string $subtitle = '', string $sound = '', string $icon = '')
 * @method static Prompter task(string $label, Closure $callback, ?int $limit = null, bool $keepSummary = false, ?string $subLabel = null)
 * @method static Prompter datatable(Collection|array $headers = [], Collection|array|null $rows = null, int $scroll = 10, string $label = '', string $hint = '', string|bool $required = false, mixed $validate = null, ?Closure $transform = null, ?Closure $filter = null)
 * @method static Prompter grid(Collection|array $items = [], ?int $maxWidth = null)
 * @method static Prompter stream()
 *
 * @see Prompter
 */
class PrompterFacade extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return Prompter::class;
    }
}
