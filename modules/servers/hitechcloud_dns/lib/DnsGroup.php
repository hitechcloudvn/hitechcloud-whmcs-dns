<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Group;

use HiTechCloud\Reseller\Action;
use HiTechCloud\Reseller\ActionResult;
use HiTechCloud\Reseller\ApiClient;
use HiTechCloud\Reseller\ServiceGroup;
use HiTechCloud\Reseller\ServiceMethods;

/**
 * DNS hosting services (managed DNS zones on a DNS service, not the DNS of a registered domain —
 * that is handled by the registrar module). Zones and records go through
 * /service/{id}/dns/{zone}/records.
 */
final class DnsGroup extends ServiceGroup
{
    public const TYPES = ['A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS', 'SRV', 'CAA', 'PTR'];

    public function slug(): string
    {
        return 'dns';
    }

    public function title(): array
    {
        return self::t('DNS', 'DNS');
    }

    public function categoryKeywords(): array
    {
        return ['dns'];
    }

    public function actions(): array
    {
        $zone = Action::input('zone_id', self::t('Mã zone', 'Zone ID'));

        return [
            new Action('zone_add', self::t('Thêm zone', 'Add zone'), [['POST /service/@service_id/dns']],
                static function (ApiClient $api, int $id, array $in): ActionResult {
                    $name = strtolower(trim((string) $in['name'], " .\t\n"));
                    if (!preg_match('/^(?=.{3,253}$)([a-z0-9-]+\.)+[a-z0-9-]{2,}$/', $name)) {
                        return ActionResult::fail('invalid zone name');
                    }
                    $res = $api->run('POST /service/' . $id . '/dns', fn ($sdk) => $sdk->dns->createZone($id, ['name' => $name]), ['name' => $name]);

                    return ActionResult::ok('zone added', ['zone_id' => $res['domain_id'] ?? $res['zone_id'] ?? null]);
                }, true, false, [Action::input('name', self::t('Tên zone (tên miền)', 'Zone name (domain)'))]),
            new Action('zone_delete', self::t('Xoá zone', 'Delete zone'), [['DELETE /service/@service_id/dns/@zone_id']],
                static function (ApiClient $api, int $id, array $in): ActionResult {
                    $zoneId = (int) $in['zone_id'];
                    $api->run('DELETE /service/' . $id . '/dns/' . $zoneId, fn ($sdk) => $sdk->dns->deleteZone($id, $zoneId));

                    return ActionResult::ok('zone deleted');
                }, true, true, [$zone]),
            new Action('record_add', self::t('Thêm bản ghi', 'Add record'), [['POST /service/@service_id/dns/@zone_id/records']],
                static function (ApiClient $api, int $id, array $in): ActionResult {
                    $type = strtoupper(trim((string) $in['type']));
                    if (!in_array($type, self::TYPES, true)) {
                        return ActionResult::fail('unsupported record type ' . $type);
                    }
                    $record = [
                        'name' => trim((string) $in['name']),
                        'type' => $type,
                        'content' => trim((string) $in['content']),
                        'ttl' => max(60, (int) ($in['ttl'] ?? 3600)),
                    ];
                    if (in_array($type, ['MX', 'SRV'], true)) {
                        $record['priority'] = (int) ($in['priority'] ?? 10);
                    }
                    $zoneId = (int) $in['zone_id'];
                    $api->run('POST /service/' . $id . '/dns/' . $zoneId . '/records', fn ($sdk) => $sdk->dns->createRecord($id, $zoneId, $record), $record);

                    return ActionResult::ok('record added');
                }, true, false, [
                    $zone,
                    Action::input('name', self::t('Tên (@ cho gốc)', 'Name (@ for apex)')),
                    Action::input('type', self::t('Loại', 'Type')),
                    Action::input('content', self::t('Giá trị', 'Value')),
                    Action::input('ttl', self::t('TTL (giây)', 'TTL (seconds)'), 'text', false),
                    Action::input('priority', self::t('Ưu tiên (MX/SRV)', 'Priority (MX/SRV)'), 'text', false),
                ]),
            new Action('record_delete', self::t('Xoá bản ghi', 'Delete record'), [['DELETE /service/@service_id/dns/@zone_id/records/@record_id']],
                static function (ApiClient $api, int $id, array $in): ActionResult {
                    $zoneId = (int) $in['zone_id'];
                    $recordId = (int) $in['record_id'];
                    $api->run('DELETE /service/' . $id . '/dns/' . $zoneId . '/records/' . $recordId, fn ($sdk) => $sdk->dns->deleteRecord($id, $zoneId, $recordId));

                    return ActionResult::ok('record deleted');
                }, true, true, [$zone, Action::input('record_id', self::t('Mã bản ghi', 'Record ID'))]),
        ];
    }

    public function overview(ApiClient $api, int $serviceId, ServiceMethods $methods): array
    {
        $data = parent::overview($api, $serviceId, $methods);
        if ($methods->has('GET', '/service/@service_id/dns')) {
            $res = $api->run('GET /service/' . $serviceId . '/dns', fn ($sdk) => $sdk->dns->getZones($serviceId));
            $zones = $res['zones'] ?? $res['domains'] ?? [];
            $data['zones'] = [];
            foreach (array_slice(is_array($zones) ? $zones : [], 0, 20) as $z) {
                if (!is_array($z)) {
                    continue;
                }
                $zoneId = (int) ($z['domain_id'] ?? $z['id'] ?? 0);
                $row = ['id' => $zoneId, 'name' => (string) ($z['name'] ?? $z['domain'] ?? ''), 'records' => []];
                if ($zoneId > 0) {
                    $detail = $api->run('GET /service/' . $serviceId . '/dns/' . $zoneId, fn ($sdk) => $sdk->dns->getZone($serviceId, $zoneId));
                    $row['records'] = $detail['records'] ?? ($detail['zone']['records'] ?? []);
                }
                $data['zones'][] = $row;
            }
        }

        return $data;
    }
}
