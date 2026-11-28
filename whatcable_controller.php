<?php

/**
 * WhatCable module class
 *
 * @package munkireport
 **/
class Whatcable_controller extends Module_controller
{
    public function __construct()
    {
        $this->module_path = dirname(__FILE__);
    }

    public function index()
    {
        echo "You've loaded the whatcable module!";
    }

    /**
     * Port rows for one client.
     *
     * @param string $serial_number
     **/
    public function get_tab_data($serial_number = '')
    {
        $serial_number = preg_replace("/[^A-Za-z0-9_\-]/", '', $serial_number);
        if ($serial_number === '') {
            jsonView(array('error' => 'Invalid serial number'), 400);
            return;
        }
        if (! authorized_for_serial($serial_number)) {
            jsonView(array('error' => 'Unauthorized access to device data'), 403);
            return;
        }

        $sql = "SELECT tool_status, tool_version, is_desktop, port_name, connection_active,
                    status, headline, subtitle, trust_tier, cable_emarker, cable_speed, cable_watts,
                    cable_current, cable_vendor, cable_type, cable_plug_type, cable_type_source,
                    cable_certified, data_bottleneck, data_verdict, data_summary, data_detail,
                    charging_summary, charging_detail, charging_bottleneck, charging_verdict,
                    charger_rated_w, offered_w,
                    bullets, thunderbolt_peer, live_link, cio_raw, power_contract, accessory_access, tunnels,
                    connected_devices, device_kind, device_vendor,
                    display_name, display_summary, display_detail, display_bottleneck, display_verdict,
                    display_mode, display_cable_assessment, adapter_name, adapter_watts, adapter_source,
                    transports, error_detail
                FROM whatcable
                WHERE serial_number = ?
                ORDER BY port_name";

        $queryobj = new Whatcable_model();
        jsonView($queryobj->query($sql, array($serial_number)));
    }

    /**
     * Ports grouped by cable trust.
     **/
    public function get_trust_widget()
    {
        $filter = get_machine_group_filter('AND');
        $sql = "SELECT whatcable.trust_tier AS label, COUNT(*) AS count
                FROM whatcable
                LEFT JOIN reportdata USING (serial_number)
                WHERE whatcable.tool_status = 'ok'
                $filter
                GROUP BY whatcable.trust_tier";

        jsonView($this->widget_rows($sql));
    }

    /**
     * Ports grouped by data-link verdict.
     **/
    public function get_verdict_widget()
    {
        $filter = get_machine_group_filter('AND');
        $sql = "SELECT whatcable.data_verdict AS label, COUNT(*) AS count
                FROM whatcable
                LEFT JOIN reportdata USING (serial_number)
                WHERE whatcable.tool_status = 'ok'
                $filter
                GROUP BY whatcable.data_verdict";

        jsonView($this->widget_rows($sql));
    }

    /**
     * Rows grouped by whether WhatCable ran.
     **/
    public function get_tool_widget()
    {
        $filter = get_machine_group_filter('AND');
        $sql = "SELECT whatcable.tool_status AS label, COUNT(*) AS count
                FROM whatcable
                LEFT JOIN reportdata USING (serial_number)
                WHERE 1=1
                $filter
                GROUP BY whatcable.tool_status";

        jsonView($this->widget_rows($sql));
    }

    /**
     * Ports grouped by display verdict.
     **/
    public function get_display_widget()
    {
        $filter = get_machine_group_filter('AND');
        $sql = "SELECT whatcable.display_verdict AS label, COUNT(*) AS count
                FROM whatcable
                LEFT JOIN reportdata USING (serial_number)
                WHERE whatcable.tool_status = 'ok'
                $filter
                GROUP BY whatcable.display_verdict";

        jsonView($this->widget_rows($sql));
    }

    /**
     * Ports grouped by charging verdict buckets.
     **/
    public function get_charging_widget()
    {
        $filter = get_machine_group_filter('AND');
        $sql = "SELECT whatcable.charging_verdict AS label, COUNT(*) AS count
                FROM whatcable
                LEFT JOIN reportdata USING (serial_number)
                WHERE whatcable.tool_status = 'ok'
                $filter
                GROUP BY whatcable.charging_verdict";

        jsonView($this->widget_rows($sql));
    }

    /**
     * @param string $sql
     * @return array
     */
    private function widget_rows($sql)
    {
        $out = array();
        $queryobj = new Whatcable_model();
        foreach ($queryobj->query($sql) as $row) {
            $out[] = array(
                'label' => $row->label,
                'count' => $row->count,
            );
        }
        return $out;
    }
}
