{{--
    View: Default Pagination Alias (vendor/pagination/default.blade.php)
    Purpose: Acts as Laravel's default pagination view entry point and delegates rendering to the custom Tailwind pagination template.
    Key Variables:
      - $paginator / $elements: Pagination variables automatically shared by Laravel's LengthAwarePaginator into the included partial.
    Main User Actions:
      - Navigate across paginated result pages via the controls rendered by vendor.pagination.tailwind.
--}}
@include('vendor.pagination.tailwind')

