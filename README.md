# itrackb4-la15-tud-jeff

# Laboratory Activity 15 — Policies and Sessions

F1 | Last week, authentication answered “Who are you?”; this week, authorization asks “What are you allowed to do?” The `MoviePolicy` answers the second question for movie actions, while `RegisterController.php` and `LoginController.php` handle the first through registration and sign-in.

F2 | `$fillable` in `User` limits which fields can be set through mass assignment, such as `User::create($validated)`; it does not prevent an explicit assignment like `$user->role = 'admin'` followed by `$user->save()` in Tinker. Leaving `role` out protects against untrusted registration or request data assigning itself admin privileges.

F3 | A guest is redirected to login by the `auth` middleware on the movie resource routes in `routes/web.php`. A signed-in non-admin passes that middleware, but `Gate::authorize('create', Movie::class)` in `MovieController` consults `MoviePolicy`, which denies the action and returns a 403.

F4 | The `/movies` list and `/movies/{movie}` detail routes stay public so visitors can browse the My Movies catalogue without an account; `MoviePolicy::viewAny()` and `view()` both allow viewing. The policy reserves changes to movie records for admins.

F5 | The controller uses `Gate::authorize()` and the list view uses `@can`, both relying on `MoviePolicy` as the shared rule. Duplicating the role check in each place could make the page show a control that the controller rejects, or leave a controller action insufficiently protected.

F6 | `SESSION_LIFETIME` counts minutes of inactivity, not the total time since login; activity renews the idle period. Laravel does not send a timeout warning, so an expired session is discovered on the next request, when the user is redirected to log in.
