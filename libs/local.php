<?php

declare(strict_types=1);

trait StatusIndicatorMonitorLocalLib
{
    private function GetFormStatus()
    {
        $formStatus = $this->GetCommonFormStatus();

        return $formStatus;
    }

    public static $STATUS_INVALID = 0;
    public static $STATUS_VALID = 1;
    public static $STATUS_RETRYABLE = 2;

    private function CheckStatus()
    {
        switch ($this->GetStatus()) {
            case IS_ACTIVE:
                $class = self::$STATUS_VALID;
                break;
            default:
                $class = self::$STATUS_INVALID;
                break;
        }

        return $class;
    }

    public static $STATE_UNKNOWN = 0;
    public static $STATE_ON = 1;
    public static $STATE_OFF = 2;
    public static $STATE_BLINK = 3;

    // Definition der Variablenprofile des Moduls (auch Grundlage der Darstellungen)
    private function ModuleVarProfile(string $ident): false|array
    {
        switch ($ident) {
            case 'StatusIndicatorMonitor.State':
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => [
                        ['Wert' => self::$STATE_UNKNOWN, 'Name' => $this->Translate('unknown'), 'Farbe' => -1],
                        ['Wert' => self::$STATE_ON, 'Name' => $this->Translate('on'), 'Farbe' => -1],
                        ['Wert' => self::$STATE_OFF, 'Name' => $this->Translate('off'), 'Farbe' => -1],
                        ['Wert' => self::$STATE_BLINK, 'Name' => $this->Translate('blink'), 'Farbe' => -1],
                    ],
                ];
                break;
            default:
                $def = false;
                break;
        }
        return $def;
    }

    private function ModuleVarProfileNames(): array
    {
        return [
            'StatusIndicatorMonitor.State',
        ];
    }

    private function InstallVarProfiles(bool $reInstall = false): void
    {
        if ($reInstall) {
            $this->SendDebug(__FUNCTION__, 'reInstall=' . $this->bool2str($reInstall), 0);
        }

        $idents = $this->ModuleVarProfileNames();
        foreach ($idents as $ident) {
            $def = $this->ModuleVarProfile($ident);
            $this->CreateVarProfile($ident, $def['varType'], $def['suffix'], $def['min'], $def['max'], $def['stepSize'], $def['digits'], $def['icon'], $def['associations'], $reInstall);
        }
    }

    // Darstellung statt Variablenprofil (aufgerufen von CommonMaintainVariable(), nur wenn Darstellungen gewählt sind)
    private function ModuleMaintainVariable(string $ident, string $profile, bool $withAction)
    {
        $def = $this->ModuleVarProfile($profile);
        if ($def == false) {
            return null;
        }
        return $this->VarProfile2Presentation($def, $withAction);
    }
}
