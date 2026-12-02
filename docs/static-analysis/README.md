## Collection type inference checks

These development-only PHPStan fixtures are not runtime examples or part of the package. With PHPStan 2.3.7 installed separately and the Composer autoloader available, run:

```sh
phpstan analyse --level=max --autoload-file=vendor/autoload.php docs/static-analysis/collection-positive.php
phpstan analyse --level=max --autoload-file=vendor/autoload.php docs/static-analysis/collection-negative.php
```

The positive fixture should produce no errors and infer the declared case and wrapper types, including first-class callables passed to wrapCasesAs(). The two-stage API fixes the native enum type through of() before inferring the wrapper type. The negative fixture must reject the unrelated enum factory and missing constructor factory. Do not add a blanket ignore or assume these fixtures pass before actually running PHPStan. Also analyse `src` separately and distinguish pre-existing Class-based diagnostics.
