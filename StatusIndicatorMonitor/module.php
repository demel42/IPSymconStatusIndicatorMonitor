<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/common.php';
require_once __DIR__ . '/../libs/local.php';

class StatusIndicatorMonitor extends IPSModuleStrict
{
    use StatusIndicatorMonitor\StubsCommonLib;
    use StatusIndicatorMonitorLocalLib;

    private static $semaphoreTM = 1000;

    private $SemaphoreID;

    public function __construct(int $InstanceID)
    {
        parent::__construct($InstanceID);

        $this->CommonConstruct(__DIR__);
        $this->SemaphoreID = __CLASS__ . '_' . $InstanceID;
    }

    public function __destruct()
    {
        $this->CommonDestruct();
    }

    public function Create(): void
    {
        parent::Create();

        $this->RegisterPropertyBoolean('module_disable', false);

        $this->RegisterPropertyString('topic', '');
        $this->RegisterPropertyString('state_name', 'Switch1');

        $this->RegisterPropertyInteger('max_age', 15 * 60);

        $this->RegisterPropertyInteger('observation_period', 3);
        $this->RegisterPropertyInteger('changes_count', 5);

        $this->RegisterPropertyInteger('inactivity_duration', 5);

        $this->RegisterPresentationProperty();

        $this->RegisterAttributeString('UpdateInfo', json_encode([]));
        $this->RegisterAttributeString('ModuleStats', json_encode([]));

        $this->SetBuffer('States', json_encode([]));

        $this->RegisterTimer('UpdateData', 0, 'IPS_RequestAction(' . $this->InstanceID . ', "UpdateData", "");');

        $this->RegisterMessage(0, IPS_KERNELMESSAGE);
    }

    public function GetCompatibleParents(): string
    {
        return '{"type": "connect", "moduleIDs": ["{C6D2AEB3-6E1F-4B2E-8E69-3A1A00246850}"]}';
    }

    public function Migrate(string $JSONData): string
    {
        parent::Migrate($JSONData);

        $data = $this->MigrateDecode($JSONData);
        if ($data == false) {
            return '';
        }
        $changed = $this->MigratePresentationProperty($data);
        return $changed ? $this->MigrateEncode($data) : '';
    }

    public function MessageSink(int $timestamp, int $senderID, int $message, array $data): void
    {
        parent::MessageSink($timestamp, $senderID, $message, $data);

        if ($message == IPS_KERNELMESSAGE && $data[0] == KR_READY) {
            $module_disable = $this->ReadPropertyBoolean('module_disable');
            if ($module_disable == false) {
                $this->SetUpdateInterval();
            }
        }
    }

    private function CheckModuleConfiguration(): array
    {
        $r = [];

        $topic = $this->ReadPropertyString('topic');
        if ($topic == '') {
            $this->SendDebug(__FUNCTION__, '"topic" is empty', 0);
            $r[] = $this->Translate('Topic is required');
        }

        return $r;
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();

        // Variablenprofile nur ohne Darstellungen anlegen; vorhandene bleiben erhalten
        if ($this->UsePresentation() == false) {
            $this->InstallVarProfiles(false);
        }

        $this->MaintainReferences();

        if ($this->CheckPrerequisites() != false) {
            $this->MaintainTimer('UpdateData', 0);
            $this->MaintainStatus(self::$IS_INVALIDPREREQUISITES);
            return;
        }

        if ($this->CheckUpdate() != false) {
            $this->MaintainTimer('UpdateData', 0);
            $this->MaintainStatus(self::$IS_UPDATEUNCOMPLETED);
            return;
        }

        if ($this->CheckConfiguration() != false) {
            $this->MaintainTimer('UpdateData', 0);
            $this->MaintainStatus(self::$IS_INVALIDCONFIG);
            return;
        }

        $vpos = 1;

        $this->CommonMaintainVariable('State', $this->Translate('State'), VARIABLETYPE_INTEGER, 'StatusIndicatorMonitor.State', $vpos++, true);
        $this->CommonMaintainVariable('Alarm', $this->Translate('Alarm'), VARIABLETYPE_BOOLEAN, '~Alert', $vpos++, true);

        $module_disable = $this->ReadPropertyBoolean('module_disable');
        if ($module_disable) {
            $this->MaintainTimer('UpdateData', 0);
            $this->MaintainStatus(IS_INACTIVE);
            return;
        }

        $this->MaintainStatus(IS_ACTIVE);

        $topic = $this->ReadPropertyString('topic');
        $this->SetReceiveDataFilter('.*' . $topic . '.*');

        if (IPS_GetKernelRunlevel() == KR_READY) {
            $this->SetUpdateInterval();
        }
    }

    private function GetFormElements()
    {
        $formElements = $this->GetCommonFormElements('Monitor status indicator');

        if ($this->GetStatus() == self::$IS_UPDATEUNCOMPLETED) {
            return $formElements;
        }

        $formElements[] = [
            'type'    => 'CheckBox',
            'name'    => 'module_disable',
            'caption' => 'Disable instance'
        ];

        $formElements[] = [
            'type'    => 'ValidationTextBox',
            'name'    => 'topic',
            'caption' => 'Topic',
        ];

        $formElements[] = [
            'type'      => 'ExpansionPanel',
            'caption'   => 'Detection of the state "flashing"',
            'expanded'  => true,
            'items'     => [
                [
                    'type'    => 'NumberSpinner',
                    'name'    => 'observation_period',
                    'minimum' => 1,
                    'suffix'  => 'Seconds',
                    'caption' => 'Observation period',
                ],
                [
                    'type'    => 'NumberSpinner',
                    'name'    => 'changes_count',
                    'minimum' => 2,
                    'caption' => 'Minimum count of changes',
                ],
            ],
        ];

        $formElements[] = [
            'type'    => 'NumberSpinner',
            'name'    => 'inactivity_duration',
            'suffix'  => 'Minutes',
            'minimum' => 0,
            'caption' => 'Maximum duration of inactivity',
        ];

        $formElements[] = $this->GetPresentationFormItem();

        $formElements = array_merge($formElements, $this->GetLoggingDebugFormElements());

        return $formElements;
    }

    private function GetFormActions()
    {
        $formActions = [];

        if ($this->GetStatus() == self::$IS_UPDATEUNCOMPLETED) {
            $formActions[] = $this->GetCompleteUpdateFormAction();

            $formActions[] = $this->GetInformationFormItem();
            $formActions[] = $this->GetReferencesFormAction();

            return $formActions;
        }

        $formActions[] = [
            'type'      => 'ExpansionPanel',
            'caption'   => 'Expert area',
            'expanded'  => false,
            'items'     => [
                $this->GetInstallVarProfilesFormItem(),
            ],
        ];

        $formActions[] = $this->GetReferencesFormAction();

        $formActions[] = $this->GetModuleActivityFormAction();

        return $formActions;
    }

    private function LocalRequestAction($ident, $value)
    {
        $r = true;
        switch ($ident) {
            case 'UpdateData':
                $this->UpdateData();
                break;
            default:
                $r = false;
                break;
        }
        return $r;
    }

    public function RequestAction(string $ident, mixed $value): void
    {
        if ($this->LocalRequestAction($ident, $value)) {
            return;
        }
        if ($this->CommonRequestAction($ident, $value)) {
            return;
        }

        if ($this->GetStatus() == IS_INACTIVE) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            return;
        }

        $this->SendDebug(__FUNCTION__, 'ident=' . $ident . ', value=' . $value, 0);

        $r = false;
        switch ($ident) {
            default:
                $this->SendDebug(__FUNCTION__, 'invalid ident ' . $ident, 0);
                break;
        }
        if ($r) {
            $this->SetValue($ident, $value);
        }
    }

    private function SetUpdateInterval(?int $sec = null): void
    {
        if (is_null($sec)) {
            $sec = $this->ReadPropertyInteger('inactivity_duration') * 60;
        }
        $this->MaintainTimer('UpdateData', $sec * 1000);
    }

    private function DetermineState($entries)
    {
        $observation_period = $this->ReadPropertyInteger('observation_period');
        $changes_count = $this->ReadPropertyInteger('changes_count');

        $now = time();
        $state = self::$STATE_UNKNOWN;
        $state_changes = 0;
        $n_entries = count($entries);
        if ($n_entries) {
            $begin = $now - $observation_period;
            $this->SendDebug(__FUNCTION__, 'now=' . date('d.m.Y H:i:s', $now) . ', begin=' . date('d.m.Y H:i:s', $begin), 0);
            // Zustandswechsel innerhalb des Beobachtungszeitraums zählen, ausgehend vom letzten (neuesten) Eintrag
            $last_state = $entries[$n_entries - 1]['state'];
            $cur_state = $last_state;
            for ($i = $n_entries - 2; $i >= 0; $i--) {
                $entry = $entries[$i];
                $this->SendDebug(__FUNCTION__, 'entry #' . $i . ' timestamp=' . date('d.m.Y H:i:s', $entry['timestamp']) . ', state=' . $this->bool2str($entry['state']), 0);
                if ($entry['timestamp'] < $begin) {
                    break;
                }
                if ($entry['state'] != $cur_state) {
                    $state_changes++;
                    $cur_state = $entry['state'];
                }
            }
            if ($state_changes >= $changes_count) {
                $state = self::$STATE_BLINK;
            } else {
                // gewollt invertiert: Eingang "ON" (Lichtsensor dunkel) bedeutet Statusanzeige aus, "OFF" Statusanzeige an
                $state = $last_state ? self::$STATE_OFF : self::$STATE_ON;
            }
        }

        $s = GetValueFormattedEx($this->GetIDForIdent('State'), $state);
        $this->SendDebug(__FUNCTION__, 'state_changes=' . $state_changes . ', determined state=' . $state . ' (' . $s . ')', 0);
        return $state;
    }

    private function SaveStateAndAlarm(int $state, bool $alarm): void
    {
        $state2text = [
            self::$STATE_UNKNOWN => 'unknown',
            self::$STATE_ON      => 'on',
            self::$STATE_OFF     => 'off',
            self::$STATE_BLINK   => 'blink',
        ];

        $old_state = $this->GetValue('State');
        if ($old_state != $state) {
            $this->AddModuleActivity('state ' . ($state2text[$old_state] ?? $old_state) . ' -> ' . ($state2text[$state] ?? $state));
        }
        $this->SetValue('State', $state);

        $old_alarm = $this->GetValue('Alarm');
        if ($old_alarm != $alarm) {
            if ($alarm) {
                $this->AddModuleActivity('alarm: no data for ' . $this->ReadPropertyInteger('inactivity_duration') . ' minutes');
            } else {
                $this->AddModuleActivity('alarm cleared');
            }
        }
        $this->SetValue('Alarm', $alarm);
    }

    public function ReceiveData(string $data): string
    {
        if ($this->CheckStatus() == self::$STATUS_INVALID) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            return '';
        }

        $this->SendDebug(__FUNCTION__, 'data=' . $data, 0);
        $buffer = $this->DataFlowDecode($data);
        if ($buffer == false || isset($buffer['Topic'], $buffer['Payload']) == false) {
            $this->SendDebug(__FUNCTION__, 'malformed data, skip', 0);
            return '';
        }

        $topic = (string) $buffer['Topic'];
        $payload = @json_decode((string) $buffer['Payload'], true);
        if (is_array($payload) == false) {
            $payload = [];
        }

        $this->SendDebug(__FUNCTION__, 'topic=' . $topic . ', payload=' . print_r($payload, true), 0);

        $topicV = explode('/', $topic);
        if (count($topicV) < 3) {
            $this->SendDebug(__FUNCTION__, 'unexpected topic, skip', 0);
            return '';
        }
        switch ($topic) {
            case 'tele/' . $topicV[1] . '/SENSOR':
                $state_name = $this->ReadPropertyString('state_name');
                if (isset($payload[$state_name]) == false) {
                    $this->SendDebug(__FUNCTION__, 'item "' . $state_name . '" missing', 0);
                    return '';
                }
                $payload_state = $payload[$state_name];
                if (isset($payload['Time']) == false) {
                    $this->SendDebug(__FUNCTION__, 'item "Time" missing', 0);
                    return '';
                }
                $payload_time = $payload['Time'];
                $payload_ts = strtotime((string) $payload_time);
                if ($payload_ts === false) {
                    $this->SendDebug(__FUNCTION__, 'invalid "Time" ' . $payload_time, 0);
                    return '';
                }

                if (IPS_SemaphoreEnter($this->SemaphoreID, self::$semaphoreTM) == false) {
                    $this->SendDebug(__FUNCTION__, 'unable to lock sempahore ' . $this->SemaphoreID, 0);
                    return '';
                }

                $max_age = $this->ReadPropertyInteger('max_age');
                $observation_period = $this->ReadPropertyInteger('observation_period');

                $t = microtime(true);
                $ts = (int) floor($t);
                $ms = (int) floor(($t - $ts) * 1000);
                $delay = (int) floor(($t - $payload_ts) * 1000);

                $this->SendDebug(__FUNCTION__, 'cur_ts=' . date('d.m.Y H:i:s', $ts) . '.' . $ms . ', payload_ts=' . date('d.m.Y H:i:s', $payload_ts) . ', delay=' . $delay . 'ms', 0);

                $now = time();
                $states = @json_decode($this->GetBuffer('States'), true);
                if ($states == false || isset($states['entries']) == false) {
                    $this->SendDebug(__FUNCTION__, 'no valid saved "States" (' . $this->GetBuffer('States') . ')', 0);
                    $states = [
                        'timestamp' => $now,
                        'entries'   => [],
                    ];
                } else {
                    $this->SendDebug(__FUNCTION__, 'n_entries=' . count($states['entries']) . ', timestamp=' . date('d.m.Y H:i:s', $states['timestamp']), 0);
                }
                $entries = $states['entries'];
                $n_entries = count($entries);
                $begin = $now - $max_age;
                $this->SendDebug(__FUNCTION__, 'now=' . date('d.m.Y H:i:s', $now) . ', begin=' . date('d.m.Y H:i:s', $begin), 0);
                $new_entries = [];
                for ($i = 0; $i < $n_entries; $i++) {
                    $entry = $entries[$i];
                    $this->SendDebug(__FUNCTION__, 'entry #' . $i . ' timestamp=' . date('d.m.Y H:i:s', $entry['timestamp']) . ', state=' . $this->bool2str($entry['state']), 0);
                    if ($entry['timestamp'] < $begin) {
                        continue;
                    }
                    $new_entries[] = $entry;
                }
                $new_entries[] = [
                    'timestamp' => $payload_ts,
                    'state'     => $payload_state == 'ON'
                ];
                $states['timestamp'] = $now;
                $states['entries'] = $new_entries;

                $this->SetBuffer('States', json_encode($states));

                $state = $this->DetermineState($new_entries);
                $alarm = false;
                $this->SaveStateAndAlarm($state, $alarm);

                IPS_SemaphoreLeave($this->SemaphoreID);

                $this->SendDebug(__FUNCTION__, 'state=' . $this->CheckVarProfile4Value('StatusIndicatorMonitor.State', $state) . ', alarm=' . $this->bool2str($alarm), 0);

                if ($state == self::$STATE_BLINK) {
                    $this->SetUpdateInterval($observation_period + 1);
                } else {
                    $this->SetUpdateInterval();
                }
                break;
            case 'tele/' . $topicV[1] . '/STATE':
                break;
        }

        return '';
    }

    private function UpdateData(): void
    {
        if ($this->CheckStatus() == self::$STATUS_INVALID) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            return;
        }

        if (IPS_SemaphoreEnter($this->SemaphoreID, self::$semaphoreTM) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock sempahore ' . $this->SemaphoreID, 0);
            return;
        }

        $states = @json_decode($this->GetBuffer('States'), true);
        if ($states == false) {
            $this->SendDebug(__FUNCTION__, 'no valid saved "States" (' . $this->GetBuffer('States') . ')', 0);
        } else {
            $this->SendDebug(__FUNCTION__, 'n_entries=' . count($states['entries'] ?? []) . ', timestamp=' . date('d.m.Y H:i:s', (int) ($states['timestamp'] ?? 0)), 0);
        }
        $entries = $states['entries'] ?? [];
        $state = $this->DetermineState($entries);

        // Alarm, wenn seit "inactivity_duration" Minuten keine Daten kamen (0: keine Überwachung)
        $inactivity_duration = $this->ReadPropertyInteger('inactivity_duration');
        if (isset($states['timestamp']) && $inactivity_duration > 0) {
            $alarm = (time() - $states['timestamp']) >= $inactivity_duration * 60;
        } else {
            $alarm = false;
        }
        $this->SaveStateAndAlarm($state, $alarm);

        IPS_SemaphoreLeave($this->SemaphoreID);

        $this->SendDebug(__FUNCTION__, 'state=' . $this->CheckVarProfile4Value('StatusIndicatorMonitor.State', $state) . ', alarm=' . $this->bool2str($alarm), 0);

        $this->SetUpdateInterval();
    }
}
