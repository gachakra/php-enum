## Collection type inference checks

These development-only PHPStan fixtures are not runtime examples or part of the package. With PHPStan 2.3.7 installed separately and the Composer autoloader available, run:

```sh
phpstan analyse --level=max --autoload-file=vendor/autoload.php docs/static-analysis/collection-positive.php
phpstan analyse --level=max --autoload-file=vendor/autoload.php docs/static-analysis/collection-negative.php
```

The positive fixture should produce no errors and infer the declared case and wrapper types, including first-class callables passed to wrapCasesAs(). The two-stage API fixes the native enum type through of() before inferring the wrapper type. The negative fixture must reject the unrelated enum factory and missing constructor factory. Do not add a blanket ignore or assume these fixtures pass before actually running PHPStan. Also analyse `src` separately and distinguish pre-existing Class-based diagnostics.

## Dynamic first-class callable inference

PHPStan 2.3.7 (also reproduced on `2.3.x-dev@d8b6eb0`) loses the callable signature when a static method is converted to a first-class callable through a variable of type `class-string<T>`, even though a normal static method call can be inferred. This is an analyser limitation, not an EnumEx runtime or generic API limitation. Psalm 7.24.1 preserves the signature without an annotation.

The [class-string Airmail example](../../examples/NativeExtension/Strategies/AirmailPostageByType.php) retains first-class callable syntax and supplies a local PHPStan-specific annotation:

```php
/** @phpstan-var \Closure(AirmailWeight): AirmailRateStrategy $rateFactory */
$rateFactory = $rateType::from(...);
```

Independent review of commit [5222d64](https://github.com/gachakra/php-enumex/commit/5222d64eb51848194740c8f17480db36fcef52ed) verified that PHPStan at maximum level reports zero diagnostics for this example (previously three), infers the wrapper as `AirmailRateStrategy` and the unwrapped case as `AirmailWeight`, and that runtime results are unchanged on PHP 8.4.28 and 8.5.13. Ordinary `@var` also works, but Psalm reports `UnnecessaryVarAnnotation` for it with `--find-unused-variables`; Psalm reads both annotation tags.

The annotation supplies a signature that PHPStan cannot independently verify for this expression. Keep it local to the example; do not weaken the generic contract or suppress unrelated diagnostics. The main README intentionally retains the unannotated PHP syntax. Recheck inference without the annotation when upgrading PHPStan, and remove the workaround once the signature and downstream wrapper type are inferred correctly.

See also the [PHPStan first-class callable implementation inspected during the investigation](https://github.com/phpstan/phpstan-src/blob/d8b6eb084efdb3d40df6f93e34bd5affed6bcb43/src/Reflection/InitializerExprTypeResolver.php#L832-L866).
