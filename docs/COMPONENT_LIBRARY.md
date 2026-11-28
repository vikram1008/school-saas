# Unified Architecture Component Library

Welcome to the School SaaS Global Component Library. This architecture-level component system provides a unified, production-ready foundation designed to replace isolated, page-specific inline styles with standardized Blade components and design tokens.

---

## 1. Architectural Principles

1. **DRY & Centralized:** Reusable UI elements reside in `resources/views/components/` and are invoked across any view via `<x-component-name>`.
2. **Standardized Styling:** Avoid page-specific inline styles and custom CSS. All visual styling relies on centralized design tokens and utility classes located in `resources/css/app.css` and the theme's core Bootstrap variables.
3. **Interactive Storybook Explorer:** An interactive component explorer is available at `/components` where developers can view live previews, search components, and copy ready-to-use Blade code snippets with a single click.
4. **HTML Attribute Passthrough:** Every component merges `$attributes` (`$attributes->merge(['class' => ...])`) so callers can apply custom utility classes (`mb-3`, `w-100`, etc.), event listeners, Alpine.js / Livewire directives, or accessibility attributes without breaking encapsulation.
5. **Resilient Defaults:** Sensible defaults are configured for all props via `@props([...])`.
6. **Dark Mode & Responsive:** Fully compatible with both light and dark themes using CSS variables and Bootstrap 5 responsive breakpoints.

---

## 2. Design System Tokens (`resources/css/app.css`)

The design system exposes standard CSS variables for border radiuses, box shadows, smooth transitions, and brand gradients:

| Token | Light Value | Dark Value / Note |
|---|---|---|
| `--app-radius-sm` | `0.375rem` | Standard small inputs / buttons |
| `--app-radius-md` | `0.5rem` | Buttons, standard badges |
| `--app-radius-lg` | `0.75rem` | Cards, icon containers |
| `--app-radius-xl` | `1rem` | Metric cards, modals, hero banners |
| `--app-radius-pill` | `50rem` | Pill badges, round chips |
| `--app-shadow-subtle` | `0 2px 6px rgba(67, 89, 113, 0.06)` | Elevated cards baseline |
| `--app-shadow-hover` | `0 14px 34px rgba(105, 108, 255, 0.16)` | Smooth hover lift state |
| `--app-gradient-primary` | `#696cff` to `#a855f7` (135deg) | Primary brand gradient |
| `--app-gradient-success` | `#28c76f` to `#48da89` (135deg) | Success indicators |
| `--app-gradient-warning` | `#ff9f43` to `#ffb976` (135deg) | Warning indicators |
| `--app-gradient-info` | `#00cfe8` to `#4ce0f4` (135deg) | Informational banners |

---

## 3. Component Catalog

### 3.1 Button (`<x-button>`)
Centralized action component. Renders `<button>` by default, or an `<a>` anchor tag automatically when `href` is supplied.

#### Props
| Prop | Type | Default | Description |
|---|---|---|---|
| `variant` | string | `'primary'` | `'primary'`, `'secondary'`, `'success'`, `'danger'`, `'warning'`, `'info'`, `'dark'`, `'light'`, `'outline-*'`, `'label-*'` |
| `size` | string | `null` | `'sm'`, `'lg'`, or default medium |
| `icon` | string | `null` | Tabler icon name without `ti tabler-` prefix (e.g. `'plus'`, `'download'`) |
| `iconPosition`| string | `'start'` | `'start'` or `'end'` |
| `href` | string | `null` | When provided, renders `<a>` with button styling |
| `type` | string | `'button'` | Button type: `'button'`, `'submit'`, `'reset'` |
| `disabled` | bool | `false` | Disables interaction and applies visual disabled state |
| `loading` | bool | `false` | Shows an inline spinner and disables clicking |

#### Code Examples
```blade
{{-- Primary Action --}}
<x-button variant="primary" icon="plus">
    Add New School
</x-button>

{{-- Link Button --}}
<x-button href="{{ route('superadmin.schools.index') }}" variant="outline-primary" size="sm" icon="arrow-right" iconPosition="end">
    View All Schools
</x-button>

{{-- Soft Label Button with Loading State --}}
<x-button variant="label-success" :loading="$isSubmitting">
    Save Changes
</x-button>
```

---

### 3.2 Card (`<x-card>`)
Standardized container for panels, forms, and data views.

#### Props
| Prop | Type | Default | Description |
|---|---|---|---|
| `title` | string | `null` | Card title displayed in header |
| `subtitle` | string | `null` | Small subtitle below title |
| `icon` | string | `null` | Tabler icon placed beside title |
| `hoverable` | bool | `false` | Adds lift transition and hover shadow |
| `bordered` | bool | `false` | Adds subtle borders separating header, body, and footer |
| `headerClass`| string | `''` | Extra CSS classes for card header |
| `bodyClass` | string | `''` | Extra CSS classes for card body |
| `footerClass`| string | `''` | Extra CSS classes for card footer |

#### Slots
- Default slot: Card body content
- `<x-slot:actions>`: Top-right header actions/buttons
- `<x-slot:header>`: Full custom header override
- `<x-slot:footer>`: Card footer content

#### Code Examples
```blade
<x-card title="Student Enrollment" subtitle="Current academic year" icon="users" hoverable>
    <x-slot:actions>
        <x-button variant="outline-primary" size="sm" icon="filter">Filter</x-button>
        <x-button variant="primary" size="sm" icon="download">Export</x-button>
    </x-slot:actions>

    <p>Main content goes here.</p>

    <x-slot:footer>
        <small class="text-muted">Updated 5 minutes ago</small>
    </x-slot:footer>
</x-card>
```

---

### 3.3 Stat Card (`<x-stat-card>`)
Specialized KPI card with icon container, metric counter, trend indicators, and status badges.

#### Props
| Prop | Type | Default | Description |
|---|---|---|---|
| `title` | string | **Required** | Metric description (e.g., `'Monthly Revenue'`) |
| `value` | string/number | **Required** | Primary stat value (e.g., `'₹1,45,000'`) |
| `icon` | string | `null` | Tabler icon name (e.g. `'currency-rupee'`) |
| `color` | string | `'primary'` | Theme color: `'primary'`, `'success'`, `'warning'`, `'danger'`, `'info'` |
| `badge` | string | `null` | Pill label in top-right (e.g. `'Active'`) |
| `badgeColor` | string | `null` | Optional override for badge color |
| `subtitle` | string | `null` | Sub-label or comparison text |
| `trend` | string | `null` | `'up'` or `'down'` to render directional arrow |
| `trendValue` | string | `null` | Trend value (e.g. `'+12.5%'`) |
| `href` | string | `null` | Makes the entire stat card clickable |

#### Code Examples
```blade
<x-stat-card
    title="Total Schools"
    value="{{ $totalSchools }}"
    icon="building"
    color="primary"
    badge="Tenants"
    trend="up"
    trendValue="+4 this month"
    subtitle="vs last month"
>
    <div class="d-flex gap-2">
        <x-badge color="success" dot pulse variant="label">24 Active</x-badge>
        <x-badge color="danger" dot variant="label">2 Inactive</x-badge>
    </div>
</x-stat-card>
```

---

### 3.4 Hero Banner (`<x-hero-banner>`)
Full-width gradient hero for page headers and welcome screens. Replaces ad-hoc inline background styles.

#### Props
| Prop | Type | Default | Description |
|---|---|---|---|
| `title` | string | **Required** | Primary hero heading |
| `subtitle` | string | `null` | Supporting description text |
| `badge` | string | `null` | Pill chip at top (e.g. `'Super Admin'`) |
| `badgeIcon` | string | `null` | Icon inside pill chip |
| `gradient` | string | `'primary'` | Gradient theme: `'primary'`, `'success'`, `'warning'`, `'info'`, `'dark'` |

#### Slots
- `<x-slot:stats>`: Metric stat boxes aligned on the right side
- `<x-slot:actions>`: CTA action buttons

#### Code Examples
```blade
<x-hero-banner
    badge="Super Admin"
    badgeIcon="shield-check"
    title="Welcome back, {{ auth()->user()->name }}! 🚀"
    subtitle="Here's a live overview of all your schools & revenue today."
>
    <x-slot:stats>
        <div class="app-hero-stat-box">
            <div class="text-white-50 small">Schools</div>
            <div class="text-white fw-bold fs-4">{{ $totalSchools }}</div>
            <div class="text-white-50 small">Total</div>
        </div>
    </x-slot:stats>
</x-hero-banner>
```

---

### 3.5 Page Header (`<x-page-header>`)
Standardizes page title, breadcrumbs navigation, and top-level action buttons.

#### Props
| Prop | Type | Default | Description |
|---|---|---|---|
| `title` | string | **Required** | Page title |
| `subtitle` | string | `null` | Supporting description |
| `breadcrumbs` | array | `[]` | Array of `['label' => '...', 'url' => '...']` items |

#### Slots
- `<x-slot:actions>`: Action buttons on the right

#### Code Examples
```blade
<x-page-header
    title="Fee Structure"
    subtitle="Manage fee templates and instalment rules"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('tenant.dashboard')],
        ['label' => 'Fees', 'url' => route('tenant.fees.index')],
        ['label' => 'Structure'],
    ]"
>
    <x-slot:actions>
        <x-button variant="primary" icon="plus">Create Fee Head</x-button>
    </x-slot:actions>
</x-page-header>
```

---

### 3.6 Form Inputs (`<x-input>`, `<x-select>`, `<x-textarea>`, `<x-checkbox>`)
Form components integrate seamlessly with Laravel's validation errors (`$errors`), old input (`old($name)`), and HTML5 attributes.

#### `<x-input>` Props
| Prop | Type | Default | Description |
|---|---|---|---|
| `name` | string | **Required** | Form field name; used for error matching and `old()` lookup |
| `label` | string | `null` | Field label |
| `type` | string | `'text'` | `'text'`, `'email'`, `'password'`, `'number'`, `'date'`, etc. |
| `value` | mixed | `null` | Initial value (overridden by `old($name)` if present) |
| `placeholder`| string| `null` | Input placeholder |
| `icon` | string | `null` | Icon displayed inside input box |
| `iconPosition`| string | `'start'` | `'start'` or `'end'` |
| `required` | bool | `false` | Displays asterisk `*` and adds `required` attribute |
| `disabled` | bool | `false` | Disables field |
| `readonly` | bool | `false` | Readonly state |
| `helper` | string | `null` | Help text displayed beneath input (hidden if validation fails) |

#### `<x-select>` Props
| Prop | Type | Default | Description |
|---|---|---|---|
| `name` | string | **Required** | Form field name |
| `label` | string | `null` | Field label |
| `options` | array | `[]` | Associative array `['value' => 'Label']` |
| `selected` | mixed | `null` | Preselected value |
| `placeholder`| string| `null` | Default empty option |
| `required` | bool | `false` | Required flag |
| `helper` | string | `null` | Helper text |

#### `<x-textarea>` Props
| Prop | Type | Default | Description |
|---|---|---|---|
| `name` | string | **Required** | Form field name |
| `label` | string | `null` | Field label |
| `rows` | int | `3` | Number of rows |
| `value` | string | `null` | Default text |
| `placeholder`| string| `null` | Placeholder text |
| `required` | bool | `false` | Required flag |

#### `<x-checkbox>` Props
| Prop | Type | Default | Description |
|---|---|---|---|
| `name` | string | **Required** | Field name |
| `label` | string | **Required** | Label alongside checkbox |
| `checked` | bool | `false` | Checkbox state |
| `isSwitch` | bool | `false` | Renders as toggle switch (`form-switch`) |

#### Form Code Examples
```blade
{{-- Text Input with Icon & Validation --}}
<x-input
    name="school_name"
    label="School Name"
    placeholder="e.g. Springfield Public School"
    icon="building"
    required
/>

{{-- Email Input with Old Value & Help Text --}}
<x-input
    name="contact_email"
    label="Official Email"
    type="email"
    placeholder="admin@school.com"
    icon="mail"
    helper="Invoices and notices will be dispatched to this address."
    required
/>

{{-- Dropdown Select --}}
<x-select
    name="academic_year_id"
    label="Academic Year"
    placeholder="-- Select Year --"
    :options="['1' => '2025-2026', '2' => '2026-2027']"
    required
/>

{{-- Toggle Switch --}}
<x-checkbox
    name="is_active"
    label="Active School Status"
    isSwitch
    :checked="$school->is_active ?? true"
/>
```

---

### 3.7 Badge (`<x-badge>`)
Supports solid badges, soft label backgrounds, outline styles, and pulsing status dots.

#### Props
| Prop | Type | Default | Description |
|---|---|---|---|
| `color` | string | `'primary'` | `'primary'`, `'success'`, `'danger'`, `'warning'`, `'info'`, `'secondary'`, `'dark'` |
| `variant` | string | `'label'` | `'label'` (soft background), `'solid'`, `'outline'` |
| `pill` | bool | `false` | Rounded pill shape |
| `dot` | bool | `false` | Status dot indicator |
| `pulse` | bool | `false` | Animated pulsing radar effect for live status |
| `icon` | string | `null` | Icon inside badge |

#### Code Examples
```blade
{{-- Live Status Indicator --}}
<x-badge color="success" dot pulse variant="label" pill>
    Live Active
</x-badge>

{{-- Warning Outline Badge --}}
<x-badge color="warning" variant="outline" icon="alert-triangle">
    Payment Overdue
</x-badge>
```

---

### 3.8 Alert (`<x-alert>`)
Dismissible feedback messages with auto-detected status icons.

#### Props
| Prop | Type | Default | Description |
|---|---|---|---|
| `color` | string | `'primary'` | Alert theme (`'primary'`, `'success'`, `'danger'`, `'warning'`, `'info'`) |
| `title` | string | `null` | Optional alert heading |
| `icon` | string | `null` | Override icon |
| `dismissible` | bool | `true` | Includes close button |

#### Code Examples
```blade
<x-alert color="success" title="Subscription Renewed">
    The school subscription for 2026-2027 has been updated successfully.
</x-alert>
```

---

### 3.9 Empty State (`<x-empty-state>`)
Polished empty placeholder for zero-result queries, blank lists, dashboard widgets, and new tables. Always prefer `<x-empty-state>` over ad-hoc empty HTML blocks.

#### Props
| Prop | Type | Default | Description |
|---|---|---|---|
| `icon` | string | `'folder-off'` | Centered illustration icon (Tabler name without `ti tabler-` prefix) |
| `title` | string | `'No records found'` | Primary heading |
| `description` | string | `null` | Explanatory message |
| `color` | string | `'primary'` | Theme tint for icon badge: `'primary'`, `'secondary'`, `'success'`, `'danger'`, `'warning'`, `'info'` |
| `compact` | bool | `false` | Reduces padding and icon size for compact spaces like dashboard cards |

#### Code Examples
```blade
{{-- Standard Empty State (Tables / Full Pages) --}}
<x-empty-state
    icon="school-off"
    color="info"
    title="No schools found"
    description="Get started by provisioning your first tenant school."
>
    <x-slot:action>
        <x-button href="{{ route('superadmin.schools.create') }}" variant="primary" icon="plus" class="rounded-pill">
            Create First School
        </x-button>
    </x-slot:action>
</x-empty-state>

{{-- Compact Empty State (Dashboard Widgets) --}}
<x-empty-state
    icon="bell-off"
    color="info"
    compact
    title="No Notices Published Yet"
    description="Announcements and circulars will appear here."
/>
```

---

### 3.10 Modal (`<x-modal>`)
Encapsulated Bootstrap 5 modal with trigger slot and standardized header/footer styling.

#### Props
| Prop | Type | Default | Description |
|---|---|---|---|
| `id` | string | **Required** | Modal DOM ID |
| `title` | string | `null` | Modal header title |
| `size` | string | `null` | `'sm'`, `'lg'`, `'xl'`, `'fullscreen'` |
| `centered` | bool | `true` | Centered on screen |
| `scrollable` | bool | `false` | Scrollable body |
| `staticBackdrop`| bool | `false` | Disables closing on outside click |

#### Code Examples
```blade
<x-modal id="confirmDeleteModal" title="Delete School Record" size="sm">
    <x-slot:trigger>
        <x-button variant="label-danger" size="sm" icon="trash">Delete</x-button>
    </x-slot:trigger>

    <p>Are you sure you want to permanently delete this school? This action cannot be undone.</p>

    <x-slot:footer>
        <x-button variant="secondary" data-bs-dismiss="modal">Cancel</x-button>
        <x-button variant="danger" icon="trash">Confirm Delete</x-button>
    </x-slot:footer>
</x-modal>
```

---

### 3.11 Table (`<x-table>`)
Responsive data table wrapper with uniform header typography, borders, and pagination slot.

#### Props
| Prop | Type | Default | Description |
|---|---|---|---|
| `striped` | bool | `false` | Alternating row shading |
| `hover` | bool | `true` | Highlights row on hover |
| `bordered` | bool | `false` | Full grid borders |
| `small` | bool | `false` | Compact cell padding |
| `responsive` | bool | `true` | Enables horizontal scrolling wrapper |

#### Code Examples
```blade
<x-table hover>
    <x-slot:header>
        <tr>
            <th>School</th>
            <th>Domain</th>
            <th class="text-center">Students</th>
            <th class="text-end">Actions</th>
        </tr>
    </x-slot:header>

    @forelse($schools as $school)
        <tr>
            <td class="fw-semibold">{{ $school->name }}</td>
            <td>{{ $school->domain }}</td>
            <td class="text-center">{{ $school->students_count }}</td>
            <td class="text-end">
                <x-button href="{{ route('superadmin.schools.show', $school) }}" variant="label-primary" size="sm" icon="eye" />
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="4">
                <x-empty-state title="No schools found" />
            </td>
        </tr>
    @endforelse

    <x-slot:pagination>
        {{ $schools->links() }}
    </x-slot:pagination>
</x-table>
```

---

## 4. How to Extend & Best Practices

1. **Adding a New Component:**
   - Create a Blade file in `resources/views/components/{name}.blade.php`.
   - Always declare properties using `@props([...])`.
   - Always pass through attributes using `$attributes->merge(['class' => '...'])`.
2. **Custom CSS:**
   - If a component requires distinct styling or animations, define it inside `resources/css/app.css` using the `.app-*` namespace prefix to keep classes organized and prevent collisions.
3. **Form Validation Integration:**
   - Always use `@error($name)` and the `is-invalid` class with `.invalid-feedback` for consistent visual validation across all forms.
