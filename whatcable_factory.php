<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */
$factory->define(Whatcable_model::class, function (Faker\Generator $faker, array $attributes = []) {
    static $portIndex = [];
    static $toolStatus = [];

    $serial = $attributes['serial_number'] ?? '_default';
    if (! isset($toolStatus[$serial])) {
        // Demo seed: installed + working. Avoid tool_status=error (shows as a real failure).
        $toolStatus[$serial] = $faker->boolean(90) ? 'ok' : 'not_installed';
        $portIndex[$serial] = 0;
    }

    $tool_status = $toolStatus[$serial];
    $ports = ['Left', 'Right', 'USB-C'];
    $port_i = $portIndex[$serial] % count($ports);
    $portIndex[$serial]++;

    $active = $tool_status === 'ok' && $faker->boolean(80);
    $trust = $active
        ? $faker->randomElement(['green', 'green', 'green', 'amber'])
        : 'none';
    $speed = $active ? $faker->randomElement(['40 Gb/s', '40 Gb/s', '20 Gb/s', '10 Gb/s']) : null;
    $watts = $active ? $faker->randomElement([60, 100, 140, 240]) : null;
    $port = $ports[$port_i];

    return [
        'tool_status' => $tool_status,
        'tool_version' => $tool_status === 'not_installed' ? null : $faker->numerify('#.#.#'),
        'is_desktop' => $faker->boolean(40) ? 1 : 0,
        'port_name' => $tool_status === 'ok' ? $port : null,
        'connection_active' => $active ? 1 : 0,
        'status' => $active ? $faker->randomElement(['Connected', 'Charging', 'Data only']) : null,
        'headline' => $active ? $faker->randomElement([
            'USB4 cable, full speed',
            'Thunderbolt 4 cable',
            'USB-C charge cable',
        ]) : null,
        'subtitle' => $active ? $port : null,
        'trust_tier' => $trust,
        'cable_emarker' => $active ? ($faker->boolean(80) ? 1 : 0) : null,
        'cable_speed' => $speed,
        'cable_watts' => $watts,
        'cable_current' => $active ? $faker->randomElement(['3A', '5A']) : null,
        'cable_vendor' => $active ? $faker->randomElement(['Apple', 'CalDigit', 'Anker', 'Other']) : null,
        'cable_type' => $active ? $faker->randomElement(['passive', 'active']) : null,
        'cable_certified' => $active ? ($faker->boolean(70) ? 1 : 0) : null,
        'data_bottleneck' => $active ? $faker->optional(0.2)->randomElement(['cable', 'port', 'device']) : null,
        'data_verdict' => $active ? $faker->randomElement(['fine', 'fine', 'fine', 'cable', 'none']) : 'none',
        'data_summary' => $active ? "USB4 cable, {$speed}, {$watts}W PD" : null,
        'data_detail' => $active ? $faker->optional(0.4)->randomElement([
            'Full USB4 link negotiated; no cable bottleneck detected.',
            'Cable supports Thunderbolt 4 at advertised speed.',
        ]) : null,
        'charging_summary' => $active ? $faker->optional(0.5)->randomElement(['100W PD', '60W PD', 'Not charging']) : null,
        'charging_detail' => $active ? $faker->optional(0.3)->randomElement([
            'Power Delivery contract established.',
            'Charging at reduced wattage.',
        ]) : null,
        'charging_bottleneck' => $active ? $faker->optional(0.2)->randomElement(['possibleCableLimit', 'hostLimit']) : null,
        'charging_verdict' => $active ? $faker->randomElement(['none', 'none', 'none', 'other', 'cable']) : 'none',
        'charger_rated_w' => $active ? $faker->optional(0.2)->randomElement([96, 140]) : null,
        'offered_w' => $active ? $faker->optional(0.2)->randomElement([60, 67]) : null,
        'adapter_name' => $active ? $faker->optional(0.4)->randomElement(['96W Power Adapter', '140W Power Adapter']) : null,
        'adapter_watts' => $active ? $faker->optional(0.4)->randomElement([96, 140]) : null,
        'adapter_source' => $active ? $faker->optional(0.4)->randomElement(['AC', 'MagSafe']) : null,
        'cable_plug_type' => $active ? $faker->optional(0.5)->randomElement(['Type-C', 'Type-A']) : null,
        'cable_type_source' => $active ? $faker->optional(0.5)->randomElement(['emarker', 'controller']) : null,
        'bullets' => $active ? implode("\n", [
            'eMarker present',
            $faker->randomElement(['USB4 capable', 'Thunderbolt 4 capable']),
            $faker->randomElement(['Full power contract', 'Reduced power contract']),
        ]) : null,
        'thunderbolt_peer' => $active ? $faker->optional(0.3)->randomElement(['Display', 'Dock', 'Drive']) : null,
        'live_link' => $active ? $faker->optional(0.5)->randomElement(['40G', '20G', '10G']) : null,
        'cio_raw' => null,
        'power_contract' => $active ? $faker->optional(0.5)->randomElement(['100W', '60W', '15W']) : null,
        'accessory_access' => null,
        'tunnels' => $active ? $faker->optional(0.2)->randomElement(['PCIe', 'DisplayPort', 'USB']) : null,
        'connected_devices' => $active ? $faker->optional(0.4)->randomElement([
            "CalDigit TS4\nLG UltraFine",
            'Samsung T7',
            'Apple Studio Display',
        ]) : null,
        'device_kind' => $active ? $faker->optional(0.5)->randomElement(['dock', 'display', 'storage', 'hub']) : null,
        'device_vendor' => $active ? $faker->optional(0.5)->randomElement(['CalDigit', 'Apple', 'Samsung', 'LG']) : null,
        'display_name' => $active ? $faker->optional(0.3)->randomElement(['Studio Display', 'UltraFine 5K', 'Pro Display XDR']) : null,
        'display_summary' => $active ? $faker->optional(0.3)->randomElement([
            'Display running at full quality',
            'Monitor can do more than it is set to',
        ]) : null,
        'display_detail' => null,
        'display_bottleneck' => $active ? $faker->optional(0.3)->randomElement(['fine', 'belowMonitorMax']) : null,
        'display_verdict' => $active ? $faker->randomElement(['none', 'none', 'fine', 'settings', 'warning']) : 'none',
        'display_mode' => $active ? $faker->optional(0.3)->randomElement(['3840x2160@60', '1920x1080@60']) : null,
        'display_cable_assessment' => $active ? $faker->optional(0.2)->randomElement(['unlikelyTheCable', 'possibleCableLimit']) : null,
        'transports' => $active ? $faker->optional(0.4)->randomElement(['USB4', 'Thunderbolt 4', 'USB 3.2']) : null,
        'error_detail' => null,
    ];
});
