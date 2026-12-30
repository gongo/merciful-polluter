<?php
namespace Gongo\MercifulPolluter\Test;

use Gongo\MercifulPolluter\Session;

/**
 * @runTestsInSeparateProcesses
 */
class SessionTest extends TestCase
{
    private $object = null;

    public function testPollute()
    {
        $this->object = new Session;

        session_start();

        $_SESSION['userId'] = '1234';
        $_SESSION['userName'] = 'Jack';

        $this->object->pollute();

        global $userId, $userName;
        $this->assertEquals($_SESSION['userId'], $userId);
        $this->assertEquals($_SESSION['userName'], $userName);

        // Reference global to session
        $userId = '99999';
        $this->assertEquals('99999', $_SESSION['userId']);
    }

    public function testPolluteReport()
    {
        $this->object = new Session;

        session_start();

        $_SESSION['userId'] = '1234';
        $_SESSION['_GET'] = 'Cracked';

        $calls = array();
        $this->object->setReporter(function (array $injectedVariables) use (&$calls) {
            $calls[] = $injectedVariables;
        });
        $this->object->pollute();

        $this->assertEquals(
            array(
                array(
                    array('name' => 'userId', 'origin' => "\$_SESSION['userId']"),
                ),
            ),
            $calls
        );
    }

    public function testPolluteReportWithDefaultReporter()
    {
        $this->object = new Session;

        session_start();

        unset($_SERVER['SCRIPT_NAME']);
        $_SESSION['userId'] = '1234';

        $errors = array();
        set_error_handler(function ($errno, $errstr) use (&$errors) {
            $errors[] = array($errno, $errstr);
        });

        $this->object->enableReport();
        $this->object->pollute();

        restore_error_handler();

        $this->assertEquals(
            array(
                array(
                    E_USER_DEPRECATED,
                    "MercifulPolluter: 1 variable injected (may depend on register_globals): "
                    . "\$userId from \$_SESSION['userId']"
                ),
            ),
            $errors
        );
    }

    public function testPolluteOverwritesExistingGlobals()
    {
        $this->object = new Session;

        session_start();

        $GLOBALS['userId'] = 'old';
        $GLOBALS['cart'] = array('old' => 1);
        $_SESSION['userId'] = '1234';
        $_SESSION['cart'] = array('new' => 2);

        $this->object->pollute();

        $this->assertEquals('1234', $GLOBALS['userId']);
        // Unlike Request, arrays are not merged.
        $this->assertEquals(array('new' => 2), $GLOBALS['cart']);
    }

    /**
     * NOTE: Why not use `@expectedException` or `$this->expectWarning()` ?
     *
     * Expecting E_WARNING and E_USER_WARNING is deprecated and will no longer be possible in PHPUnit 10.
     *
     * @see https://phpunit.de/announcements/phpunit-10.html
     * @see https://codeseekah.com/2023/03/01/testing-warnings-in-phpunit-9/
     */
    public function testPolluteSessionNotStarted()
    {
        $errored = null;
        set_error_handler(function($errno, $errstr) use (&$errored) {
            $errored = [$errno, $errstr];
            restore_error_handler();
        });
        
        $this->object = new Session;
        $this->object->pollute();

        list($errno, $errstr) = $errored;
        $this->assertEquals(E_USER_WARNING, $errno);
        $this->assertEquals('The session not yet started (Ignoring)', $errstr);
    }

    /**
     * session_id('abc') makes session_id() non-empty, but does not create $_SESSION.
     */
    public function testPolluteSessionNotStartedWithSessionId()
    {
        session_id('abc');

        $errors = array();
        set_error_handler(function ($errno, $errstr) use (&$errors) {
            $errors[] = array($errno, $errstr);
        });

        $this->object = new Session;
        $this->object->pollute();

        restore_error_handler();

        $this->assertEquals(
            array(array(E_USER_WARNING, 'The session not yet started (Ignoring)')),
            $errors
        );
    }

    /**
     * $_SESSION is still available after session_write_close().
     */
    public function testPolluteAfterSessionWriteClose()
    {
        $this->object = new Session;

        session_start();
        $_SESSION['userId'] = '1234';
        session_write_close();

        $this->object->pollute();

        global $userId;
        $this->assertEquals('1234', $userId);
    }

    /**
     * @see https://github.com/gongo/merciful-polluter/issues/2
     */
    public function testPolluteSpecifiedBlacklist()
    {
        $this->object = new Session;

        session_start();

        $_SESSION['_GET'] = '1234';
        $_SESSION['_POST'] = array('userId', 'Evil');
        $_SESSION['userId'] = 'Jack';

        $this->object->pollute();

        $this->assertNotEquals($_SESSION['_GET'], $_GET);
        $this->assertNotEquals($_SESSION['_POST'], $_POST);

        global $userId;
        $this->assertEquals('Jack', $userId);
    }

    public function testPolluteOnly()
    {
        $this->object = new Session;

        session_start();

        $GLOBALS['existing'] = 'global';
        $_SESSION['userId'] = '1234';
        $_SESSION['userName'] = 'Jack';
        $_SESSION['existing'] = 'session';
        $_SESSION['_GET'] = 'Cracked';
        $session = $_SESSION;

        $calls = array();
        $this->object->setReporter(function (array $injectedVariables) use (&$calls) {
            $calls[] = $injectedVariables;
        });
        $this->object->only(array('userId', '_GET'));
        $this->object->pollute();

        $this->assertSame('1234', $GLOBALS['userId']);
        $this->assertArrayNotHasKey('userName', $GLOBALS);
        $this->assertSame('global', $GLOBALS['existing']);
        $this->assertNotSame('Cracked', $_GET);
        $this->assertSame($session, $_SESSION);
        $this->assertSame(
            array(array(array('name' => 'userId', 'origin' => "\$_SESSION['userId']"))),
            $calls
        );

        // Only the allowed variable refers to the session.
        $GLOBALS['userId'] = '99999';
        $GLOBALS['userName'] = 'Evil';
        $GLOBALS['existing'] = 'changed';
        $this->assertSame('99999', $_SESSION['userId']);
        $this->assertSame('Jack', $_SESSION['userName']);
        $this->assertSame('session', $_SESSION['existing']);
    }

    public function testPolluteOnlyWithEmptyArrayInjectsNothing()
    {
        $this->object = new Session;

        session_start();

        $_SESSION['userId'] = '1234';

        $this->object->only(array());
        $this->object->pollute();

        $this->assertArrayNotHasKey('userId', $GLOBALS);
        $this->assertSame(array('userId' => '1234'), $_SESSION);
    }

    /**
     * @see RequestTest::testPolluteOnlyComparesIntegerKeysAsStrings()
     */
    public function testPolluteOnlyWithOverriddenInjectToGlobal()
    {
        $this->object = new SessionRecordingVariables;

        session_start();

        $_SESSION = array(0 => 'zero', 1 => 'one', 'userId' => '1234', 'userName' => 'Jack');

        $this->object->only(array('userId', '01'));
        $this->object->pollute();

        // PHP cannot save integer keys to the session.
        unset($_SESSION[0], $_SESSION[1]);

        $this->assertSame(array('userId' => '1234'), $this->object->received);
    }

    public function testPolluteOnlyFromSubclassCallingInjectToGlobal()
    {
        $this->object = new SessionCallingInjectToGlobal;

        session_start();

        $this->object->only(array('userId'));
        $this->object->polluteCustom(array('userId' => '1234', 'userName' => 'Jack'));

        $this->assertSame('1234', $GLOBALS['userId']);
        $this->assertArrayNotHasKey('userName', $GLOBALS);
        $this->assertSame(array('userId' => '1234'), $_SESSION);
    }
}

/**
 * A subclass overriding `injectToGlobal()` without calling the parent.
 */
class SessionRecordingVariables extends Session
{
    public $received = array();

    protected function injectToGlobal(array $theVariables)
    {
        $this->received = $theVariables;
    }
}

/**
 * A subclass calling `injectToGlobal()` directly, as existing users may do.
 */
class SessionCallingInjectToGlobal extends Session
{
    public function polluteCustom(array $variables)
    {
        $this->injectToGlobal($variables);
    }
}
