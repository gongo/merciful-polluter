<?php
namespace Gongo\MercifulPolluter;

class Request extends Base
{
    /** @var bool */
    private $magicQuotesGpc = false;

    /**
     * Origins of the variables being injected in `injectToGlobal()`, e.g. array('id' => "$_GET['id']").
     *
     * It is not an argument of `injectToGlobal()` to keep compatibility with subclasses overriding it.
     *
     * @var array<string|int, string>
     */
    private $currentOrigins = array();

    /**
     * @return void
     */
    public function pollute()
    {
        if ($this->magicQuotesGpc) {
            $this->applyMagicQuotesGpc();
        }
        $this->injectFileToGlobal();
        $this->injectEGPCSToGlobal();
        $this->flushReport();
    }

    /**
     * @return void
     */
    public function enableMagicQuotesGpc()
    {
        $this->magicQuotesGpc = true;
    }

    /**
     * @return void
     */
    public function disableMagicQuotesGpc()
    {
        $this->magicQuotesGpc = false;
    }

    /**
     * Inject $_FILES to global variables.
     *
     * The naming rule when injected
     *
     *     $_FILES['upfile']['tmp_name'] => $upfile
     *     $_FILES['upfile']['size']     => $upfile_size
     *     $_FILES['upfile']['type']     => $upfile_type
     *
     * @return void
     */
    private function injectFileToGlobal()
    {
        foreach ($_FILES as $field => $info) {
            $values = array();
            $origins = array();

            /** @var array<string, mixed> $info */
            foreach ($info as $key => $value) {
                if ($key === 'tmp_name') {
                    $name = $field;
                } else {
                    $name = "{$field}_{$key}";
                }
                $values[$name] = $value;
                $origins[$name] = $this->formatOrigin('$_FILES', array($field, $key));
            }

            $this->injectToGlobalWithOrigins($values, $origins);
        }
    }

    /**
     * Inject `EGPCS` to global variables.
     *
     * `EGPCS` means $_ENV, $_GET, $_POST, $_COOKIE and $_SERVER.
     *
     * @return void
     */
    private function injectEGPCSToGlobal()
    {
        $injectedFlag = array(
            'e' => false,
            'g' => false,
            'p' => false,
            'c' => false,
            's' => false
        );

        foreach ($this->getInjectVariables() as $name) {
            if (!isset($injectedFlag[$name]) || $injectedFlag[$name]) {
                continue;
            }

            switch ($name) {
                case 'e':
                    $this->injectSuperGlobalToGlobal($_ENV, '$_ENV');
                    break;
                case 'g':
                    $this->injectSuperGlobalToGlobal($_GET, '$_GET');
                    break;
                case 'p':
                    $this->injectSuperGlobalToGlobal($_POST, '$_POST');
                    break;
                case 'c':
                    $this->injectSuperGlobalToGlobal($_COOKIE, '$_COOKIE');
                    break;
                case 's':
                    $this->injectSuperGlobalToGlobal($_SERVER, '$_SERVER');
                    break;
            }

            $injectedFlag[$name] = true;
        }
    }

    /**
     * @return string[]
     */
    protected function getInjectVariables()
    {
        return str_split(
            strtolower(ini_get('variables_order')) // @phpstan-ignore argument.type
        );
    }

    /**
     * Recursively applies `addslashes` to each key (and value) of the array, as magic_quotes_gpc does.
     *
     * @param mixed $theVariables
     * @param bool $withValues false to escape only the keys (e.g. $_FILES[x]['tmp_name'])
     * @return mixed
     */
    private function addSlashesRecursive($theVariables, $withValues = true)
    {
        if (!is_array($theVariables)) {
            $isStringable = is_scalar($theVariables) || $theVariables === null;

            return $withValues && $isStringable ? addslashes((string) $theVariables) : $theVariables;
        }

        $escaped = array();
        foreach ($theVariables as $key => $value) {
            $escaped[is_string($key) ? addslashes($key) : $key] = $this->addSlashesRecursive($value, $withValues);
        }

        return $escaped;
    }

    /**
     * @param mixed[] $theVariables
     * @param string $theSuperGlobal e.g. '$_GET'
     * @return void
     */
    private function injectSuperGlobalToGlobal(array $theVariables, $theSuperGlobal)
    {
        $origins = array();
        foreach (array_keys($theVariables) as $key) {
            $origins[$key] = $this->formatOrigin($theSuperGlobal, array($key));
        }

        $this->injectToGlobalWithOrigins($theVariables, $origins);
    }

    /**
     * @param mixed[] $theVariables
     * @param array<string|int, string> $theOrigins
     * @return void
     */
    private function injectToGlobalWithOrigins(array $theVariables, array $theOrigins)
    {
        $this->currentOrigins = $theOrigins;
        // Filter here too, for subclasses overriding injectToGlobal() without calling the parent.
        $this->injectToGlobal($this->filterAllowedVariables($theVariables));
        $this->currentOrigins = array();
    }

    /**
     * Subclasses overriding this without calling the parent are not reported.
     *
     * @param mixed[] $theVariables
     * @return void
     */
    protected function injectToGlobal(array $theVariables)
    {
        foreach ($this->filterAllowedVariables($theVariables) as $name => $value) {
            if ($this->ignoringVariable($name)) {
                continue;
            }

            if (isset($GLOBALS[$name]) && is_array($GLOBALS[$name]) && is_array($value)) {
                $GLOBALS[$name] = array_replace_recursive($GLOBALS[$name], $value);
            } else {
                $GLOBALS[$name] = $value;
            }

            $this->collectInjectedVariable(
                $name,
                isset($this->currentOrigins[$name]) ? $this->currentOrigins[$name] : null
            );
        }
    }

    /**
     * @return void
     */
    private function applyMagicQuotesGpc()
    {
        $_GET = $this->addSlashesRecursive($_GET);
        $_POST = $this->addSlashesRecursive($_POST);
        $_COOKIE = $this->addSlashesRecursive($_COOKIE);
        $_REQUEST = $this->addSlashesRecursive($_REQUEST);

        $files = array();
        foreach ($_FILES as $field => $info) {
            $escapedField = addslashes((string) $field);
            $files[$escapedField] = array();
            /** @var array<string, mixed> $info */
            foreach ($info as $key => $value) {
                // Only the values of name and type are escaped. tmp_name is left as is,
                // in case upload_tmp_dir contains escapeable characters.
                // full_path is also left as is: it was added in PHP 8.1, so code from the
                // magic_quotes_gpc era (up to PHP 5.3) never reads it.
                // Keys are still escaped, as PHP does ("escape only the variable name." in main/rfc1867.c).
                $files[$escapedField][$key] = $this->addSlashesRecursive(
                    $value,
                    $key === 'name' || $key === 'type'
                );
            }
        }
        $_FILES = $files;
    }
}
