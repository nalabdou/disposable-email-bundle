.PHONY: install test coverage cs cs-fix stan ci clean

# ── Setup ──────────────────────────────────────────────────────────────────────
install:
	composer install

# ── Tests ──────────────────────────────────────────────────────────────────────
test:
	XDEBUG_MODE=coverage vendor/bin/phpunit

coverage:
	XDEBUG_MODE=coverage vendor/bin/phpunit \
		--coverage-html coverage/html \
		--coverage-clover coverage/clover.xml
	@echo "Coverage report: coverage/html/index.html"

# ── Code quality ──────────────────────────────────────────────────────────────
cs:
	vendor/bin/php-cs-fixer check --diff --ansi

cs-fix:
	vendor/bin/php-cs-fixer fix --ansi

stan:
	vendor/bin/phpstan analyse --ansi --memory-limit=256M


# ── CI ────────────────────────────────────────────────────────────────────────
ci: cs stan test
	@echo ""
	@echo "✅  All CI checks passed."

# ── Cleanup ───────────────────────────────────────────────────────────────────
clean:
	rm -rf vendor coverage .php-cs-fixer.cache .phpunit.result.cache .phpunit.cache
