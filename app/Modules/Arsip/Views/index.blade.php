{{--
    Arsip Module Index Entry View
    Purpose: Acts as the default entry view for the Arsip (Archive) module by delegating rendering to the documents index template.
    Key Variables: Passes through all view variables provided by the controller to `arsip::documents.index`.
    Main User Actions: Handled within `arsip::documents.index` (browse, search, filter, and manage archived documents).
--}}
@include('arsip::documents.index')
