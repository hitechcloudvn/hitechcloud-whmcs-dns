<?php

/**
 * HiTechCloud Managed DNS — WHMCS provisioning module (hitechcloud_dns).
 *
 * Resells HiTechCloud Managed DNS through the User API. Requires the core addon
 * (modules/addons/hitechcloud, repository hitechcloud-whmcs-core): it holds the API client,
 * the encrypted token, logging, product import and the daily sync.
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

const HITECHCLOUD_DNS_CORE_MISSING = 'HiTechCloud core addon is not installed: install hitechcloud-whmcs-core into modules/addons/hitechcloud first.';

function hitechcloud_dns_core(): ?\HiTechCloud\Reseller\Whmcs\ServerModule
{
    static $module = null;
    if ($module === null) {
        $bootstrap = (defined('ROOTDIR') ? ROOTDIR : dirname(__DIR__, 3)) . '/modules/addons/hitechcloud/bootstrap.php';
        if (!is_file($bootstrap)) {
            return null;
        }
        require_once $bootstrap;
        require_once __DIR__ . '/lib/DnsGroup.php';
        $module = hitechcloud_reseller_server_module(new \HiTechCloud\Reseller\Group\DnsGroup());
    }

    return $module;
}

/** @return array<string, mixed> */
function hitechcloud_dns_MetaData(): array
{
    $m = hitechcloud_dns_core();

    return $m !== null ? $m->metaData() : ['DisplayName' => 'HiTechCloud Managed DNS (core missing)', 'APIVersion' => '1.1', 'RequiresServer' => false];
}

/** @return array<string, array<string, mixed>> */
function hitechcloud_dns_ConfigOptions(): array
{
    $m = hitechcloud_dns_core();

    return $m !== null ? $m->configOptions() : ['Core' => ['Type' => 'text', 'Description' => HITECHCLOUD_DNS_CORE_MISSING]];
}

/**
 * @param array<string, mixed> $params
 * @return array<int|string, string>
 */
function hitechcloud_dns_ProductLoader(array $params): array
{
    $m = hitechcloud_dns_core();
    if ($m === null) {
        throw new \RuntimeException(HITECHCLOUD_DNS_CORE_MISSING);
    }

    return $m->productLoader($params);
}

/**
 * @param array<string, mixed> $params
 * @return array{success: bool, error?: string}
 */
function hitechcloud_dns_TestConnection(array $params): array
{
    $m = hitechcloud_dns_core();

    return $m !== null ? $m->testConnection($params) : ['success' => false, 'error' => HITECHCLOUD_DNS_CORE_MISSING];
}

/** @param array<string, mixed> $params */
function hitechcloud_dns_CreateAccount(array $params): string
{
    $m = hitechcloud_dns_core();

    return $m !== null ? $m->create($params) : HITECHCLOUD_DNS_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_dns_SuspendAccount(array $params): string
{
    $m = hitechcloud_dns_core();

    return $m !== null ? $m->suspend($params) : HITECHCLOUD_DNS_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_dns_UnsuspendAccount(array $params): string
{
    $m = hitechcloud_dns_core();

    return $m !== null ? $m->unsuspend($params) : HITECHCLOUD_DNS_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_dns_TerminateAccount(array $params): string
{
    $m = hitechcloud_dns_core();

    return $m !== null ? $m->terminate($params) : HITECHCLOUD_DNS_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_dns_ChangePackage(array $params): string
{
    $m = hitechcloud_dns_core();

    return $m !== null ? $m->changePackage($params) : HITECHCLOUD_DNS_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_dns_Renew(array $params): string
{
    $m = hitechcloud_dns_core();

    return $m !== null ? $m->renew($params) : HITECHCLOUD_DNS_CORE_MISSING;
}

/**
 * @param array<string, mixed> $params
 * @return array<string, string>
 */
function hitechcloud_dns_AdminServicesTabFields(array $params): array
{
    $m = hitechcloud_dns_core();

    return $m !== null ? $m->adminServicesTabFields($params) : ['HiTechCloud' => HITECHCLOUD_DNS_CORE_MISSING];
}

/** @param array<string, mixed> $params */
function hitechcloud_dns_AdminServicesTabFieldsSave(array $params): void
{
    $m = hitechcloud_dns_core();
    if ($m !== null) {
        $m->adminServicesTabFieldsSave($params);
    }
}

/** @return array<string, string> */
function hitechcloud_dns_AdminCustomButtonArray(): array
{
    $m = hitechcloud_dns_core();

    return $m !== null ? $m->adminButtons() : [];
}

/** @param array<string, mixed> $params */
function hitechcloud_dns_syncnow(array $params): string
{
    $m = hitechcloud_dns_core();

    return $m !== null ? $m->syncNow($params) : HITECHCLOUD_DNS_CORE_MISSING;
}

/**
 * @param array<string, mixed> $params
 * @return array<string, mixed>
 */
function hitechcloud_dns_ClientArea(array $params): array
{
    $m = hitechcloud_dns_core();

    return $m !== null ? $m->clientArea($params) : ['templatefile' => 'templates/clientarea', 'vars' => ['hc_error' => HITECHCLOUD_DNS_CORE_MISSING, 'hc_actions' => [], 'hc_sections' => [], 'hc_result' => null]];
}

/** @param array<string, mixed> $params */
function hitechcloud_dns_action_zone_add(array $params): string
{
    $m = hitechcloud_dns_core();

    return $m !== null ? $m->runAction($params, 'zone_add')->whmcs() : HITECHCLOUD_DNS_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_dns_action_zone_delete(array $params): string
{
    $m = hitechcloud_dns_core();

    return $m !== null ? $m->runAction($params, 'zone_delete')->whmcs() : HITECHCLOUD_DNS_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_dns_action_record_add(array $params): string
{
    $m = hitechcloud_dns_core();

    return $m !== null ? $m->runAction($params, 'record_add')->whmcs() : HITECHCLOUD_DNS_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_dns_action_record_delete(array $params): string
{
    $m = hitechcloud_dns_core();

    return $m !== null ? $m->runAction($params, 'record_delete')->whmcs() : HITECHCLOUD_DNS_CORE_MISSING;
}

