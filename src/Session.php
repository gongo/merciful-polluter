<?php
namespace Gongo\MercifulPolluter;

class Session extends Base
{
    /**
     * @return void
     */
    public function pollute()
    {
        // Do not use session_status(): $_SESSION is still available after session_write_close().
        if (session_id() === '' || !isset($_SESSION)) {
            trigger_error(
                'The session not yet started (Ignoring)',
                E_USER_WARNING
            );
            return;
        }

        // Filter here too, for subclasses overriding injectToGlobal() without calling the parent.
        $this->injectToGlobal($this->filterAllowedVariables($_SESSION));
        $this->flushReport();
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

            $GLOBALS[$name] = $value;
            $_SESSION[$name] =& $GLOBALS[$name];

            $this->collectInjectedVariable($name, $this->formatOrigin('$_SESSION', array($name)));
        }
    }
}
