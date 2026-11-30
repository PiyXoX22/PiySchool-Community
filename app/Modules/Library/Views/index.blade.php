{{--
    Library Module Entry View
    Purpose: Serves as the default entry view for the Library module by delegating directly to the books catalog index view.
    Key variables: Passes through all view variables provided by the controller to `library::books.index`.
    Main user actions: Handled inside the included `library::books.index` template.
--}}
@include('library::books.index')
