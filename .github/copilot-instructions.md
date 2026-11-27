# Copilot Instructions

## Project overview

This repository is a Laravel 13 application for classroom administration and a real-time spelling bee.

Main technologies:
- PHP 8.3+
- Laravel 13
- Filament 5 for the `/admin` administration panel
- Livewire 4 for interactive pages and reusable components
- Mary UI and DaisyUI/Tailwind CSS for views
- Laravel Reverb and Laravel Echo for real-time events
- Pest 4/PHPUnit for tests
- Vite 8 for frontend assets

## Repository layout

- `app/Models/` - Eloquent models.
- `app/Http/Controllers/` - HTTP controllers and JSON/API endpoints.
- `app/Livewire/` - reusable Livewire PHP controller classes.
- `app/Events/` - broadcast and application events.
- `app/Services/` - application services.
- `app/Filament/Resources/` - Filament admin resources. Each resource usually includes:
  - `*Resource.php`
  - `Pages/`
  - `Schemas/`
  - `Tables/`
- `app/Providers/Filament/AdminPanelProvider.php` - Filament panel configuration.
- `routes/web.php` - web, Livewire, and API routes.
- `routes/channels.php` - broadcast channel authorization.
- `resources/views/` - Blade views.
- `resources/views/components/` - Livewire single-file components (including `⚡`-named components).
- `resources/views/pages/spelling-bee/` - spelling bee Livewire pages.
- `resources/css/` and `resources/js/` - Tailwind, DaisyUI, and Reverb/Echo assets.
- `database/migrations/` - database schema changes.
- `database/factories/` and `database/seeders/` - test data and seed data.
- `tests/Feature/` - Pest feature tests.
- `tests/Unit/` - Pest unit tests.

## Application domains

### Spelling bee

The real-time spelling bee is centered on:
- `BeeParticipant`
- `BeeWordJunior`
- `BeeWordSenior`
- `BeeParticipantController`
- `SpellingController`
- `SpellingLog`
- `Spellword`

Livewire single-file components live under `resources/views/components/` and
`resources/views/pages/spelling-bee/`. PHP logic for the participant area is
primarily in `app/Livewire/BeeParticipantController.php`.

Real-time behavior uses Laravel events and Echo. Broadcast event classes are in
`app/Events/`, and frontend subscriptions are configured in `resources/js/echo.js`.
When changing participant state or adding a new broadcast action, use the existing
`broadcast(new EventName())` pattern and keep the event channel/name aligned with
the corresponding Blade/Echo listener.

### Administration

Filament resources manage semesters, class groups, students, subjects, teaching
logs, attendance, tasks, criteria, assessments, spell words, and related records.
Follow the Filament Resource layout already used under `app/Filament/Resources/`.
Configure shared panel behavior in `app/Providers/Filament/AdminPanelProvider.php`.

## Database conventions

- Use timestamped Laravel migrations for every schema change.
- Create matching Eloquent models, factories, and seeders when introducing a
  persistent entity.
- Prefer migrations and model relationships for schema behavior instead of
  ad-hoc database code in controllers or Livewire components.
- Check existing migrations before choosing column names or relationships.
- Existing code contains some legacy names and mixed word models. Do not assume
  `Word`, `WordJunior`, `BeeWordJunior`, `BeeWordSenior`, and `Spellword` are
  interchangeable; inspect the migration and use the model that owns the feature.

Notable legacy/schema caveats:
- `Word` is associated with `sb_words`, although its migration is also inconsistent
  in the down method.
- `Spellword` is the model currently used by the `/api/words` endpoints.
- Preserve the public API and database data unless a task explicitly requests a migration.

## Coding conventions

- Follow PSR-12 and Laravel naming conventions.
- Keep controllers focused on HTTP concerns.
- Keep Livewire state and actions inside Livewire components; use Eloquent models
  for persistence and services for isolated external integrations.
- Use Eloquent attributes such as `#[Guarded]` consistently with the existing models.
- Use Blade components and Mary UI helpers already present in the project.
- Reuse existing Tailwind/DaisyUI classes and Filament abstractions.
- In Livewire code, use typed public properties and `#[Computed]`, `#[Validate]`,
  and `#[On]` attributes where they match the existing style.
- Avoid adding JavaScript when Livewire or Blade can provide the behavior.
- Keep real-time event names and channels consistent between PHP event classes,
  Livewire attributes, and Echo listeners.

## Routes and views

- Inspect `routes/web.php` before adding a page route. The application mixes
  Livewire routes and traditional controller routes.
- A Livewire page may be:
  - a full page resolved through `Route::livewire(...)`, or
  - a single-file component referenced by a Blade view.
- Livewire 4 single-file components use `resources/views/components/` or
  `resources/views/pages/`. Preserve the `⚡` naming convention for existing
  single-file components.
- The layout is `resources/views/layouts/app.blade.php`.

## Frontend and assets

- Run Vite asset changes through `resources/css/app.css` and `resources/js/app.js`.
- Filament theming is separate at `resources/css/filament/admin/theme.css`.
- Reverb environment variables begin with `VITE_REVERB_*`; see `echo.js` for usage.
- Do not commit generated `public/build/`, Vite cache, or framework cache files.

## Testing

- Add Pest feature tests for routes and HTTP behavior.
- Add Pest unit tests for isolated behavior only.
- Feature tests are currently configured in `tests/Pest.php`.
- Use the existing test framework and conventions instead of introducing another runner.

Validation commands:

```bash
php artisan test
php artisan migrate:fresh --seed
php artisan pail
npm run build
vendor/bin/pint
```

Use a targeted test or focused test file while developing, then run the relevant
broader suite before finishing.

## Development workflow

Typical setup:

```bash
composer setup
composer dev
```

`composer dev` starts the Laravel server, queue listener, Pail logs, and Vite.

Before editing:
1. Locate the matching model, migration, route, Livewire component, Blade view,
   and Filament resource.
2. Preserve existing behavior and public route/API shapes.
3. For database changes, add a migration rather than editing an old migration.
4. Update or add a focused Pest test.
5. Run `vendor/bin/pint` and the smallest relevant test command.
