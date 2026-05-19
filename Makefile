SHELL := /bin/bash
DC := docker compose
HOST ?= ember-vps

.PHONY: up down provision wp test lint phpcs assets roast-plan renewals audit vps-setup deploy rollback backup cf-plan cf-apply

up:
	@test -f .env || cp .env.example .env
	composer install
	$(DC) up -d --build

down:
	$(DC) down

provision:          ## WordPress + WooCommerce + coffees + subscriptions + wholesale + delivery
	$(DC) run --rm cli bash /scripts/provision.sh

wp:                 ## make wp ARGS="ember roast-plan"
	$(DC) run --rm cli wp $(ARGS)

test:
	vendor/bin/phpunit --testdox

lint:
	composer lint

phpcs:
	vendor/bin/phpcs

assets:
	cd wp-content/themes/ember-elementor && npm ci && npm run build

roast-plan:         ## What to roast on the next roast day
	$(DC) run --rm cli wp ember roast-plan

renewals:           ## Run due subscription renewals now (normally Action Scheduler does this hourly)
	$(DC) run --rm cli wp ember renewals run

audit:
	$(DC) run --rm cli wp ember audit

vps-setup:          ## One-time: harden + provision a fresh GoDaddy VPS (Ubuntu 24.04)
	scp -r infra/vps $(HOST):/tmp/ember-vps && ssh -t $(HOST) 'sudo bash /tmp/ember-vps/provision.sh'

deploy:             ## Zero-downtime release to the VPS
	./infra/vps/deploy.sh $(HOST)

rollback:
	./infra/vps/deploy.sh $(HOST) --rollback

backup:
	ssh $(HOST) 'sudo -u ember /srv/ember/bin/backup.sh'

cf-plan:
	cd infra/cloudflare && terraform init -upgrade && terraform plan

cf-apply:
	cd infra/cloudflare && terraform apply
