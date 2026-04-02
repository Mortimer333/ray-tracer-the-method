php:
	docker exec -it ray-php /bin/bash
cs-fix:
	@echo "Fix coding standards"
	docker exec -it ray-php php vendor/bin/php-cs-fixer fix --verbose --config=.php-cs-fixer.dist.php

test-all:
	$(MAKE) unit-test

unit-test:
	@echo "Running Unit Tests"
	docker exec -it ray-php php vendor/bin/codecept run Unit

cache-clear:
	docker exec -it ray-php composer dump

tests-build:
	@echo "Build codeception generated settings and methods"
	docker exec -it ray-php php vendor/bin/codecept build

single-test:
	docker exec -it ray-php bash ./dev/run_single_test.sh $(filter-out $@,$(MAKECMDGOALS))
