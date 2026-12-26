<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/common.php';
require_once __DIR__ . '/../libs/local.php';

require_once __DIR__ . '/../libs/parsedown/Parsedown.php';

class Markdown extends IPSModuleStrict
{
    use Markdown\StubsCommonLib;
    use MarkdownLocalLib;

    // höchstens so viele Bytes nimmt "save" an
    private static $hook_maxlen = 1048576;

    public function __construct(int $InstanceID)
    {
        parent::__construct($InstanceID);

        $this->CommonConstruct(__DIR__);
    }

    public function __destruct()
    {
        $this->CommonDestruct();
    }

    public function Create(): void
    {
        parent::Create();

        $this->RegisterPropertyBoolean('module_disable', false);

        $this->RegisterPropertyString('ipsIP', '');
        $this->RegisterPropertyInteger('ipsPort', 3777);

        $this->RegisterPropertyString('hook', '/hook/' . __CLASS__);
        $this->RegisterPropertyString('hook_user', '');
        $this->RegisterPropertyString('hook_password', '');

        $this->RegisterPropertyString('items', json_encode([]));

        $this->RegisterPropertyBoolean('opt_SafeMode', false);
        $this->RegisterPropertyBoolean('opt_MarkupEscaped', false);
        $this->RegisterPropertyBoolean('opt_BreaksEnabled', false);
        $this->RegisterPropertyBoolean('opt_UrlsLinked', true);
        $this->RegisterPropertyBoolean('opt_Inline', false);
        $this->RegisterPropertyBoolean('opt_HtmlWrapper', true);

        $this->RegisterPropertyBoolean('opt_spellChecker', false);
        $this->RegisterPropertyBoolean('opt_codeSyntaxHighlighting', false);

        $this->RegisterAttributeString('UpdateInfo', json_encode([]));
        $this->RegisterAttributeString('ModuleStats', json_encode([]));

        $this->InstallVarProfiles(false);

        $this->RegisterMessage(0, IPS_KERNELMESSAGE);
    }

    public function Destroy(): void
    {
        if (IPS_InstanceExists($this->InstanceID) == false) {
            $this->CommonCleanupHook();
        }
        parent::Destroy();
    }

    private function CheckModuleConfiguration()
    {
        $r = [];

        $hook = $this->ReadPropertyString('hook');
        if ($hook != '' && $this->HookIsUsed($hook)) {
            $this->SendDebug(__FUNCTION__, '"hook" is already used', 0);
            $r[] = $this->Translate('Webhook is already used');
        }

        $items = $this->GetItems();
        foreach ($items as $i => $item) {
            $idx = $i + 1;

            $markdown_varID = $item['markdown_varID'] ?? 1;
            if (IPS_VariableExists($markdown_varID)) {
                $var = IPS_GetVariable($markdown_varID);
                $varType = $var['VariableType'];
                if ($varType != VARIABLETYPE_STRING) {
                    $this->SendDebug(__FUNCTION__, '"markdown_varID" of item ' . $idx . ' must be type string', 0);
                    $r[] = $this->TranslateFormat('Markdown variable of item {$idx} must be type string', ['{$idx}' => $idx]);
                }
            } else {
                $this->SendDebug(__FUNCTION__, '"markdown_varID" of item ' . $idx . ' is missing', 0);
                $r[] = $this->TranslateFormat('Markdown variable of item {$idx} isn\'t specified', ['{$idx}' => $idx]);
            }

            $html_varID = $item['html_varID'] ?? 1;

            if (IPS_VariableExists($html_varID)) {
                $var = IPS_GetVariable($html_varID);
                $varProfile = $var['VariableCustomProfile'];
                if ($varProfile == false) {
                    $varProfile = $var['VariableProfile'];
                }
                if ($varProfile != '~HTMLBox') {
                    $this->SendDebug(__FUNCTION__, '"html_varID" of item ' . $idx . ' must have variable profile "~HTMLBox"', 0);
                    $r[] = $this->TranslateFormat('HTML variable of item {$idx} must have variable profile "~HTMLBox"', ['{$idx}' => $idx]);
                }
            }
        }

        return $r;
    }

    private function GetItems(): array
    {
        $items = @json_decode($this->ReadPropertyString('items'), true);
        if (is_array($items) == false) {
            $this->SendDebug(__FUNCTION__, 'invalid property "items"', 0);
            $items = [];
        }
        return array_values($items);
    }

    // Index des Eintrags zur Markdown-Variable, false falls nicht konfiguriert
    private function FindItem(array $items, $markdown_varID): int|string|false
    {
        foreach ($items as $i => $item) {
            if ($markdown_varID == ($item['markdown_varID'] ?? 1)) {
                return $i;
            }
        }
        return false;
    }

    // prüft die per Webhook übergebenen Variablen, bricht bei Fehler mit 404 ab; liefert den Index des Eintrags
    private function CheckHookVariables(array $items, $markdown_varID, $html_varID)
    {
        if (IPS_VariableExists($markdown_varID) == false) {
            $this->SendDebug(__FUNCTION__, '.... unknown/invalid markdown_varID "' . $markdown_varID . '"', 0);
            http_response_code(404);
            die('Unknown/invalid markdown variable!');
        }
        $i = $this->FindItem($items, $markdown_varID);
        if ($i === false) {
            $this->SendDebug(__FUNCTION__, '.... markdown_varID ' . $markdown_varID . ' not found in list', 0);
            http_response_code(404);
            die('Markdown variable is not permitted!');
        }
        if (is_null($html_varID) == false && $this->IsValidID($html_varID)) {
            if (IPS_VariableExists($html_varID) == false) {
                $this->SendDebug(__FUNCTION__, '.... unknown/invalid html_varID "' . $html_varID . '"', 0);
                http_response_code(404);
                die('Unknown/invalid HTML variable!');
            }
            if ($html_varID != ($items[$i]['html_varID'] ?? 1)) {
                $this->SendDebug(__FUNCTION__, '.... html_varID ' . $html_varID . ' doesn\'t match markdown_varID', 0);
                http_response_code(404);
                die('HTML variable doesn\'t match markdown variable!');
            }
        }
        return $i;
    }

    public function MessageSink(int $timestamp, int $senderID, int $message, array $data): void
    {
        parent::MessageSink($timestamp, $senderID, $message, $data);

        if ($message == IPS_KERNELMESSAGE && $data[0] == KR_READY) {
            $hook = $this->ReadPropertyString('hook');
            if ($hook != '') {
                $this->CommonRegisterHook($hook);
            }
        }
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();

        $this->MaintainReferences();
        $items = $this->GetItems();
        foreach ($items as $item) {
            $markdown_varID = $item['markdown_varID'] ?? 1;
            if (IPS_VariableExists($markdown_varID)) {
                $this->RegisterReference($markdown_varID);
            }
            $html_varID = $item['html_varID'] ?? 1;
            if (IPS_VariableExists($html_varID)) {
                $this->RegisterReference($html_varID);
            }
        }

        if ($this->CheckPrerequisites() != false) {
            $this->MaintainStatus(self::$IS_INVALIDPREREQUISITES);
            return;
        }

        if ($this->CheckUpdate() != false) {
            $this->MaintainStatus(self::$IS_UPDATEUNCOMPLETED);
            return;
        }

        if ($this->CheckConfiguration() != false) {
            $this->MaintainStatus(self::$IS_INVALIDCONFIG);
            return;
        }

        $module_disable = $this->ReadPropertyBoolean('module_disable');
        if ($module_disable) {
            $this->MaintainStatus(IS_INACTIVE);
            return;
        }

        $this->MaintainStatus(IS_ACTIVE);

        if (IPS_GetKernelRunlevel() == KR_READY) {
            $hook = $this->ReadPropertyString('hook');
            if ($hook != '') {
                $this->CommonRegisterHook($hook);
            }
        }
    }

    private function GetFormElements()
    {
        $formElements = $this->GetCommonFormElements('Markdown convert to HTML');

        if ($this->GetStatus() == self::$IS_UPDATEUNCOMPLETED) {
            return $formElements;
        }

        $hook = $this->ReadPropertyString('hook');
        if ($this->ReadPropertyBoolean('module_disable') == false && $hook != '') {
            $hint = $this->HookOwnerHint($hook);
            if ($hint != '') {
                $formElements[] = [
                    'type'    => 'Label',
                    'bold'    => true,
                    'caption' => $hint,
                ];
            }
        }

        $formElements[] = [
            'type'    => 'CheckBox',
            'name'    => 'module_disable',
            'caption' => 'Disable instance'
        ];

        $formElements[] = [
            'type'     => 'ExpansionPanel',
            'items'    => [
                [
                    'type'     => 'ValidationTextBox',
                    'name'     => 'hook',
                    'validate' => $this->RegexpPattern('hook', true),
                    'caption'  => 'Webhook path'
                ],
                [
                    'type'    => 'ValidationTextBox',
                    'name'    => 'hook_user',
                    'caption' => 'User'
                ],
                $this->GetSecretFormItem('hook_password', 'Password'),
                [
                    'type'    => 'Label',
                    'caption' => 'Without user and password, the editor can only be used via "Open editor" in the expert area (access key, valid for 8 hours).'
                ],
            ],
            'caption' => 'Access to webhook',
        ];

        $formElements[] = [
            'name'    => 'items',
            'type'    => 'List',
            'add'     => true,
            'delete'  => true,
            'columns' => [
                [
                    'name' => 'markdown_varID',
                    'add'  => 1,
                    'edit' => [
                        'type'               => 'SelectVariable',
                        'validVariableTypes' => [VARIABLETYPE_STRING],
                    ],
                    'caption' => 'Markdown variable',
                    'width'   => '400px',
                ],
                [
                    'name'  => 'html_varID',
                    'add'   => 1,
                    'edit'  => [
                        'type'               => 'SelectVariable',
                        'validVariableTypes' => [VARIABLETYPE_STRING],
                    ],
                    'caption' => 'HTML variable',
                    'width'   => '400px',
                ],
                [
                    'name' => 'title',
                    'add'  => '',
                    'edit' => [
                        'type' => 'ValidationTextBox',
                    ],
                    'width'   => 'auto',
                    'caption' => 'Title',
                ],
            ],
            'caption'  => 'Editable items',
        ];

        $formElements[] = [
            'type'    => 'ExpansionPanel',
            'items'   => [
                [
                    'type'    => 'CheckBox',
                    'name'    => 'opt_SafeMode',
                    'caption' => 'Parser option "SafeMode"'
                ],
                [
                    'type'    => 'CheckBox',
                    'name'    => 'opt_MarkupEscaped',
                    'caption' => 'Parser option "MarkupEscaped"'
                ],
                [
                    'type'    => 'CheckBox',
                    'name'    => 'opt_BreaksEnabled',
                    'caption' => 'Parser option "BreaksEnabled"'
                ],
                [
                    'type'    => 'CheckBox',
                    'name'    => 'opt_UrlsLinked',
                    'caption' => 'Parser option "UrlsLinked"'
                ],
                [
                    'type'    => 'CheckBox',
                    'name'    => 'opt_Inline',
                    'caption' => 'Parser option "Inline"'
                ],
                [
                    'type'    => 'CheckBox',
                    'name'    => 'opt_HtmlWrapper',
                    'caption' => 'Add HTML code as wrapper'
                ],
            ],
            'caption' => 'Defaults for the converter options',
        ];

        $formElements[] = [
            'type'    => 'ExpansionPanel',
            'items'   => [
                [
                    'type'    => 'CheckBox',
                    'name'    => 'opt_spellChecker',
                    'caption' => 'Editor option "spellChecker"'
                ],
                [
                    'type'    => 'CheckBox',
                    'name'    => 'opt_codeSyntaxHighlighting',
                    'caption' => 'Editor option "codeSyntaxHighlighting"'
                ],
            ],
            'caption' => 'Editor configuration',
        ];

        $formElements = array_merge($formElements, $this->GetLoggingDebugFormElements(true));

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

        $expert_items = [];

        $hook = $this->ReadPropertyString('hook');
        if ($hook != '') {
            $ipsIP = $this->ReadPropertyString('ipsIP');
            $ipsPort = $this->ReadPropertyInteger('ipsPort');
            $url = $this->GetConnectUrl();
            if ($url == false) {
                $url = 'http://' . ($ipsIP != '' ? $ipsIP : gethostbyname(gethostname())) . ':' . $ipsPort;
            }
            $url = rtrim($url, '/') . $hook . '/editor';

            // zeitlich begrenzter Zugangsschlüssel; ohne Benutzer/Passwort der einzige Zugang zum Editor,
            // mit Benutzer/Passwort statt der Zugangsdaten in der URL (wird z. B. von Safari/iOS ignoriert)
            $token = $this->GetEditorToken();

            $markdown_options = [];
            $items = $this->GetItems();
            foreach ($items as $item) {
                $markdown_varID = $item['markdown_varID'] ?? 1;
                if (IPS_VariableExists($markdown_varID) == false) {
                    $this->SendDebug(__FUNCTION__, '.... unknown/invalid markdown_varID "' . $markdown_varID . '"', 0);
                    continue;
                }
                $v = '?markdown_varID=' . $markdown_varID;
                $html_varID = $item['html_varID'] ?? 1;
                if ($this->IsValidID($html_varID)) {
                    $v .= '&html_varID=' . $html_varID;
                }
                if ($token != '') {
                    $v .= '&token=' . $token;
                }

                $c = IPS_GetLocation($markdown_varID);

                $markdown_options[] = [
                    'value'   => $v,
                    'caption' => $c,
                ];
            }

            $expert_items[] = [
                'type'    => 'RowLayout',
                'items'   => [
                    [
                        'type'    => 'Select',
                        'options' => $markdown_options,
                        'name'    => 'ent',
                        'width'   => '500px',
                        'caption' => 'Markdown variable'
                    ],
                    [
                        'type'    => 'Button',
                        'caption' => 'Open editor',
                        'onClick' => 'echo  "' . $url . '$ent";',
                    ],
                ],
            ];
        }

        if ($expert_items != []) {
            $formActions[] = [
                'type'      => 'ExpansionPanel',
                'caption'   => 'Expert area',
                'expanded'  => false,
                'items'     => $expert_items,
            ];
        }

        $formActions[] = $this->GetReferencesFormAction();

        return $formActions;
    }

    protected function ProcessHookData(): void
    {
        $secrets = [$this->ReadPropertyString('hook_password')];
        $this->SendDebug(__FUNCTION__, '_SERVER=' . $this->MaskSecrets($_SERVER, $secrets), 0);
        $this->SendDebug(__FUNCTION__, '_GET=' . $this->MaskSecrets($_GET, $secrets), 0);

        $module_disable = $this->ReadPropertyBoolean('module_disable');
        if ($module_disable) {
            http_response_code(404);
            die('Instance is disabled!');
        }

        $hook_user = $this->ReadPropertyString('hook_user');
        $hook_password = $this->ReadPropertyString('hook_password');
        // Zugangsschlüssel aus "Editor öffnen"
        $editor_token = '';
        $token = (string) ($_GET['token'] ?? '');
        $token_ok = $this->CheckEditorToken($token);
        if ($token_ok) {
            $editor_token = $token;
        }
        if ($hook_user != '' || $hook_password != '') {
            $auth_user = (string) ($_SERVER['PHP_AUTH_USER'] ?? '');
            $auth_pw = (string) ($_SERVER['PHP_AUTH_PW'] ?? '');
            // Vergleich in konstanter Zeit
            $user_ok = hash_equals($hook_user, $auth_user);
            $pw_ok = hash_equals($hook_password, $auth_pw);
            if (($user_ok == false || $pw_ok == false) && $token_ok == false) {
                header('WWW-Authenticate: Basic Realm="Markdown WebHook"');
                header('HTTP/1.0 401 Unauthorized');
                echo 'Authorization required';
                return;
            }
        } elseif ($token_ok == false) {
            // ohne Benutzer/Passwort nur mit Zugangsschlüssel (sonst könnte jeder die Texte lesen und überschreiben)
            http_response_code(403);
            echo 'Access only via "Open editor" in the instance configuration';
            return;
        }

        $uri = $_SERVER['REQUEST_URI'];
        if (substr($uri, -1) == '/') {
            http_response_code(404);
            die('File not found!');
        }
        $hook = $this->ReadPropertyString('hook');
        if ($hook == '') {
            http_response_code(404);
            die('Hook isn\'t configured!');
        }
        $hook .= '/';
        $path = parse_url($uri, PHP_URL_PATH);
        $basename = substr($path, strlen($hook));
        $command = $basename;
        if (substr($command, 0, 1) == '/') {
            $command = substr($command, 1);
        }
        if ($command == '') {
            http_response_code(404);
            die('No command given!');
        }

        $items = $this->GetItems();

        $ret = '';
        switch ($command) {
            case 'editor':
                $this->SendDebug(__FUNCTION__, 'editor ...', 0);

                $markdown_varID = $_GET['markdown_varID'] ?? 1;
                $html_varID = $_GET['html_varID'] ?? 1;
                $this->SendDebug(__FUNCTION__, '... markdown_varID=' . $markdown_varID . ', html_varID=' . $html_varID, 0);

                $i = $this->CheckHookVariables($items, $markdown_varID, $html_varID);

                $title = $items[$i]['title'] ?? '';
                if ($title == '') {
                    $title = 'Variable ' . $markdown_varID . '(' . IPS_GetName($markdown_varID) . ')';
                }
                $header = 'Markdown-Editor - ' . $title;

                $ret = $this->GetEditorPage($header, $markdown_varID, $html_varID, $editor_token);
                break;
            case 'load':
                $this->SendDebug(__FUNCTION__, 'load ...', 0);

                $markdown_varID = $_GET['markdown_varID'] ?? 1;
                $this->SendDebug(__FUNCTION__, '... markdown_varID=' . $markdown_varID, 0);

                $i = $this->CheckHookVariables($items, $markdown_varID, null);

                $var = IPS_GetVariable($markdown_varID);
                $timestamp = date('d.m.Y H:i:s', (int) $var['VariableUpdated']);

                $data = [
                    'status'    => 'OK',
                    'text'      => GetValueString($markdown_varID),
                    'timestamp' => $timestamp,
                ];
                $this->SendDebug(__FUNCTION__, '... data=' . $this->MaskSecrets($data, [$hook_password, $editor_token]), 0);
                $ret = json_encode($data);
                break;
            case 'save':
                $this->SendDebug(__FUNCTION__, 'save ...', 0);

                $markdown_varID = $_GET['markdown_varID'] ?? 1;
                $html_varID = $_GET['html_varID'] ?? 1;
                $this->SendDebug(__FUNCTION__, '... markdown_varID=' . $markdown_varID . ', html_varID=' . $html_varID, 0);

                $i = $this->CheckHookVariables($items, $markdown_varID, $html_varID);

                $data = (string) file_get_contents('php://input', false, null, 0, self::$hook_maxlen + 1);
                if (strlen($data) > self::$hook_maxlen) {
                    $this->SendDebug(__FUNCTION__, '.... data exceeds ' . self::$hook_maxlen . ' bytes', 0);
                    http_response_code(413);
                    die('Payload too large');
                }
                $this->SendDebug(__FUNCTION__, '... got data="' . $this->MaskSecrets($data, [$hook_password, $editor_token]) . '"', 0);

                $markdown = null;
                $jdata = @json_decode((string) $data, true);
                if ($jdata != false) {
                    $markdown = $jdata['text'] ?? null;
                }
                if (is_string($markdown) == false) {
                    $this->SendDebug(__FUNCTION__, '.... invalid data, missing "text"', 0);
                    http_response_code(400);
                    die('Invalid data!');
                }
                $this->SendDebug(__FUNCTION__, '... markdown="' . $this->MaskSecrets($markdown, [$hook_password, $editor_token]) . '"', 0);
                SetValueString($markdown_varID, $markdown);

                if ($this->IsValidID($html_varID)) {
                    $html = $this->Convert2HTML($markdown, []);
                    $this->SendDebug(__FUNCTION__, '... html="' . $this->MaskSecrets($html, [$hook_password, $editor_token]) . '"', 0);
                    SetValueString($html_varID, $html);
                }

                $data = [
                    'status' => 'OK',
                ];
                $this->SendDebug(__FUNCTION__, '... data=' . $this->MaskSecrets($data, [$hook_password, $editor_token]), 0);
                $ret = json_encode($data);
                break;
            default:
                $this->SendDebug(__FUNCTION__, 'unknown command "' . $command . '"', 0);
                http_response_code(404);
                die('command not found!');
                break;
        }
        echo $ret . PHP_EOL;
    }

    private function LocalRequestAction($ident, $value)
    {
        $r = true;
        switch ($ident) {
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

    public function Convert2HTML(string $markdown, array $opts)
    {
        $this->SendDebug(__FUNCTION__, 'markdown=' . $markdown, 0);
        $this->SendDebug(__FUNCTION__, 'opts=' . print_r($opts, true), 0);

        $Parsedown = new Parsedown();

        $opt_SafeMode = (bool) ($opts['SafeMode'] ?? $this->ReadPropertyBoolean('opt_SafeMode'));
        $opt_MarkupEscaped = (bool) ($opts['MarkupEscaped'] ?? $this->ReadPropertyBoolean('opt_MarkupEscaped'));
        $opt_BreaksEnabled = (bool) ($opts['BreaksEnabled'] ?? $this->ReadPropertyBoolean('opt_BreaksEnabled'));
        $opt_UrlsLinked = (bool) ($opts['UrlsLinked'] ?? $this->ReadPropertyBoolean('opt_UrlsLinked'));
        $opt_Inline = (bool) ($opts['Inline'] ?? $this->ReadPropertyBoolean('opt_Inline'));
        $opt_HtmlWrapper = (bool) ($opts['HtmlWrapper'] ?? $this->ReadPropertyBoolean('opt_HtmlWrapper'));

        $Parsedown->setSafeMode($opt_SafeMode);
        $Parsedown->setMarkupEscaped($opt_MarkupEscaped);
        $Parsedown->setBreaksEnabled($opt_BreaksEnabled);
        $Parsedown->setUrlsLinked($opt_UrlsLinked);

        $html = '';

        if ($opt_HtmlWrapper) {
            $html .= '<html>' . PHP_EOL;
            $html .= '    <style>' . PHP_EOL;
            $html .= '        a:link { color: blue; background-color: transparent; text-decoration: none; }' . PHP_EOL;
            $html .= '        a:visited { color: blue; background-color: transparent; text-decoration: none; }' . PHP_EOL;
            $html .= '        a:hover { color: red; background-color: transparent; text-decoration: underline; }' . PHP_EOL;
            $html .= '        a:active { color: green; background-color: transparent; text-decoration: underline; }' . PHP_EOL;
            $html .= '    </style>' . PHP_EOL;
        }

        if ($opt_Inline) {
            $html .= $Parsedown->line($markdown) . PHP_EOL;
        } else {
            $html .= $Parsedown->text($markdown) . PHP_EOL;
        }

        if ($opt_HtmlWrapper) {
            $html .= '</html>' . PHP_EOL;
        }

        $this->SendDebug(__FUNCTION__, 'html=' . $html, 0);
        return $html;
    }

    // Zugangsschlüssel für "Editor öffnen": nur im Buffer (geht bei Neustart verloren), bei jedem Öffnen des Formulars wieder 8 Stunden gültig
    private function GetEditorToken()
    {
        $now = time();
        $token = '';
        $jtoken = @json_decode($this->GetBuffer('EditorToken'), true);
        if ($jtoken != false && ($jtoken['until'] ?? 0) > $now) {
            $token = (string) ($jtoken['token'] ?? '');
        }
        if ($token == '') {
            $token = bin2hex(random_bytes(16));
            $this->SendDebug(__FUNCTION__, 'new editor token', 0);
        }
        $this->SetBuffer('EditorToken', json_encode(['token' => $token, 'until' => $now + 8 * 60 * 60]));
        return $token;
    }

    private function CheckEditorToken(string $token)
    {
        if ($token == '') {
            return false;
        }
        $jtoken = @json_decode($this->GetBuffer('EditorToken'), true);
        if ($jtoken == false || ($jtoken['until'] ?? 0) <= time()) {
            $this->SendDebug(__FUNCTION__, 'no valid editor token', 0);
            return false;
        }
        $ok = hash_equals((string) ($jtoken['token'] ?? ''), $token);
        if ($ok == false) {
            $this->SendDebug(__FUNCTION__, 'editor token mismatch', 0);
        }
        return $ok;
    }

    private function GetEditorPage($header, $markdown_varID, $html_varID, $token = '')
    {
        $html = '';

        $opt_codeSyntaxHighlighting = $this->ReadPropertyBoolean('opt_codeSyntaxHighlighting');
        $opt_spellChecker = $this->ReadPropertyBoolean('opt_spellChecker');

        $html .= '<!DOCTYPE html>' . PHP_EOL;
        $html .= '<html>' . PHP_EOL;
        $html .= '    <head>' . PHP_EOL;
        $html .= '        <meta charset="utf-8" />' . PHP_EOL;
        $html .= '        <title>IP-Symcon - Markdown-Editor</title>' . PHP_EOL;

        // Editor (EasyMDE, Nachfolger von SimpleMDE) und Syntax-Highlighting mit fester Version und SRI-Hash
        $html .= '        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/easymde@2.21.0/dist/easymde.min.css" integrity="sha384-ZoLYv3S+AsZX+zhbN1D1+WPpc8f+DmLfxfgw+qn0Nq8wJPOYQQXEW5ZrRhcGozlG" crossorigin="anonymous">' . PHP_EOL;
        $html .= '        <script src="https://cdn.jsdelivr.net/npm/easymde@2.21.0/dist/easymde.min.js" integrity="sha384-mTM6vzy+/UiHrMBClNGViM9qEv0/26iCGqpJKhSzdnjrxbKjO3vkT62ujXQ8B5iv" crossorigin="anonymous"></script>' . PHP_EOL;

        if ($opt_codeSyntaxHighlighting) {
            $html .= '        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@highlightjs/cdn-assets@11.12.0/styles/github.min.css" integrity="sha384-eFTL69TLRZTkNfYZOLM+G04821K1qZao/4QLJbet1pP4tcF+fdXq/9CdqAbWRl/L" crossorigin="anonymous">' . PHP_EOL;
            $html .= '        <script src="https://cdn.jsdelivr.net/npm/@highlightjs/cdn-assets@11.12.0/highlight.min.js" integrity="sha384-wjfDDhOPPdjtva8vWBhWeVprSpmxisEu5aYT3q1JyACqXpdKpo3PWZTMVq24MBix" crossorigin="anonymous"></script>' . PHP_EOL;
        }

        $html .= '        <style>' . PHP_EOL;
        $html .= '            h3     { font-family: "Open Sans", sans-serif; font-size: 24px; }' . PHP_EOL;
        $html .= '            td     { font-family: "Open Sans", sans-serif; font-size: 16px; }' . PHP_EOL;
        $html .= '            button { font-family: "Open Sans", sans-serif; font-size: 16px; }' . PHP_EOL;
        $html .= '            p      { font-family: "Open Sans", sans-serif; font-size: 12px; }' . PHP_EOL;
        $html .= '        </style>' . PHP_EOL;

        // IDs nur numerisch und URLs als JS-Literal einbetten (Schutz gegen XSS über die Hook-Parameter)
        $markdown_varID = (int) $markdown_varID;
        $html_varID = $this->IsValidID((int) $html_varID) ? (int) $html_varID : 1;
        $jsFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES;
        // relativ zur Editor-URL (<hook>/editor), damit der konfigurierte Hook der Instanz verwendet wird
        $load_url = 'load?markdown_varID=' . $markdown_varID;
        $save_url = 'save?markdown_varID=' . $markdown_varID . '&html_varID=' . $html_varID;
        if ($token != '') {
            $load_url .= '&token=' . rawurlencode($token);
            $save_url .= '&token=' . rawurlencode($token);
        }

        $html .= '        <script>' . PHP_EOL;
        $html .= '            var load_url = ' . json_encode($load_url, $jsFlags) . PHP_EOL;
        $html .= '            var save_url = ' . json_encode($save_url, $jsFlags) . PHP_EOL;
        $html .= '        </script>' . PHP_EOL;
        $html .= '    </head>' . PHP_EOL;
        $html .= '    <body>' . PHP_EOL;
        $html .= '        <table width=100%>' . PHP_EOL;
        $html .= '            <tr>' . PHP_EOL;
        $html .= '                <td style="text-align: center; vertical-align: top">' . PHP_EOL;
        $html .= '                    <h3>' . htmlspecialchars($header, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h3>' . PHP_EOL;
        $html .= '                </td>' . PHP_EOL;
        $html .= '            </tr>' . PHP_EOL;
        $html .= '        </table>' . PHP_EOL;

        $html .= '        <textarea id="text"></textarea>' . PHP_EOL;

        $html .= '        <table width=100%>' . PHP_EOL;
        $html .= '            <tr>' . PHP_EOL;
        $html .= '                <td style="text-align: left; vertical-align: bottom">' . PHP_EOL;
        $html .= '                    <button id="save">' . htmlspecialchars($this->Translate('Save'), ENT_QUOTES, 'UTF-8') . '</button>' . PHP_EOL;
        $html .= '                    <button id="load">' . htmlspecialchars($this->Translate('Reload'), ENT_QUOTES, 'UTF-8') . '</button>' . PHP_EOL;
        $html .= '                </td>' . PHP_EOL;
        $html .= '                <td style="text-align: right; vertical-align: bottom">' . PHP_EOL;
        $html .= '                    <div id="timestamp">&nbsp</div>' . PHP_EOL;
        $html .= '                </td>' . PHP_EOL;
        $html .= '            </tr>' . PHP_EOL;
        $html .= '        </table>' . PHP_EOL;

        $html .= '        <script>' . PHP_EOL;
        $html .= '            var easymde = new EasyMDE({' . PHP_EOL;
        $html .= '                    element: document.getElementById("text"),' . PHP_EOL;
        $html .= '                    spellChecker: ' . $this->bool2str($opt_spellChecker) . ',' . PHP_EOL;
        $html .= '                    renderingConfig: { ' . PHP_EOL;
        $html .= '                        codeSyntaxHighlighting: ' . $this->bool2str($opt_codeSyntaxHighlighting) . ',' . PHP_EOL;
        $html .= '                    },' . PHP_EOL;
        $html .= '                });' . PHP_EOL;

        $html .= '            function load() {' . PHP_EOL;
        $html .= '                var xhr = new XMLHttpRequest();' . PHP_EOL;
        $html .= '                console.log("load: url=" + load_url);' . PHP_EOL;
        $html .= '                xhr.open ("GET", load_url);' . PHP_EOL;
        $html .= '                xhr.onreadystatechange = function () {' . PHP_EOL;
        $html .= '                        if ((xhr.status === 200) && (xhr.readyState === 4)) {' . PHP_EOL;
        $html .= '                            var data = xhr.responseText;' . PHP_EOL;
        $html .= '                            var jdata = JSON.parse(data);' . PHP_EOL;
        $html .= '                            easymde.value(jdata.text);' . PHP_EOL;
        $html .= '                            if (elem = document.getElementById("timestamp"))' . PHP_EOL;
        $html .= '                                elem.textContent = ' . json_encode($this->Translate('As of') . ': ', $jsFlags) . ' + jdata.timestamp;' . PHP_EOL;
        $html .= '                        }' . PHP_EOL;
        $html .= '                    }' . PHP_EOL;
        $html .= '                xhr.send();' . PHP_EOL;
        $html .= '            }' . PHP_EOL;

        $html .= '            load();' . PHP_EOL;

        $html .= '            document.getElementById("save").addEventListener("click",function() {' . PHP_EOL;
        $html .= '                    var jdata = {' . PHP_EOL;
        $html .= '                            "text": easymde.value(),' . PHP_EOL;
        $html .= '                        };' . PHP_EOL;
        $html .= '                    var data = JSON.stringify(jdata);' . PHP_EOL;
        $html .= '                    console.log("save: url=" +  save_url + ", jdata: ", jdata);' . PHP_EOL;
        $html .= '                    var xhr = new XMLHttpRequest();' . PHP_EOL;
        $html .= '                    xhr.open("POST", save_url, true);' . PHP_EOL;
        $html .= '                    xhr.send(data);' . PHP_EOL;
        $html .= '                    xhr.onreadystatechange = function() {' . PHP_EOL;
        $html .= '                            if (xhr.readyState == 4 && xhr.status == 200) {' . PHP_EOL;
        $html .= '                                var data = xhr.responseText;' . PHP_EOL;
        $html .= '                                var jdata = JSON.parse(data);' . PHP_EOL;
        $html .= '                                if (jdata.status != "OK") {' . PHP_EOL;
        $html .= '                                    console.log("jdata: ", jdata);' . PHP_EOL;
        $html .= '                                    alert(' . json_encode($this->Translate('Error while saving'), $jsFlags) . ');' . PHP_EOL;
        $html .= '                                } else {' . PHP_EOL;
        $html .= '                                    load();' . PHP_EOL;
        $html .= '                                }' . PHP_EOL;
        $html .= '                            } else if (xhr.readyState == 4) {' . PHP_EOL;
        $html .= '                                alert(' . json_encode($this->Translate('Error while saving'), $jsFlags) . ' + " (HTTP " + xhr.status + ")");' . PHP_EOL;
        $html .= '                            }' . PHP_EOL;
        $html .= '                        }' . PHP_EOL;
        $html .= '                });' . PHP_EOL;

        $html .= '            document.getElementById("load").addEventListener("click",function() {' . PHP_EOL;
        $html .= '                    load();' . PHP_EOL;
        $html .= '                });' . PHP_EOL;
        $html .= '        </script>' . PHP_EOL;

        $html .= '    </body>' . PHP_EOL;
        $html .= '</html>' . PHP_EOL;

        return $html;
    }
}
