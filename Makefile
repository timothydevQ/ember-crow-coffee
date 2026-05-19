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

