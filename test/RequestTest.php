<?php
namespace Gongo\MercifulPolluter\Test;

use Gongo\MercifulPolluter\Request;

/**
 * @backupGlobals enabled
 */
class RequestTest extends \Gongo\MercifulPolluter\Test\TestCase
{
    private $object = null;

    public function testPollute()
    {
        $this->setUpMethod();

        $_FILES['upfile'] = array(
            'tmp_name' => '/tmp/aqwsedrftgyhujik.txt',
            'name'     => 'test.txt',
            'type'     => 'text/plain',
            'size'     => 123
        );
        $_POST['article_id'] = 99999;
        $_GET['secret_info'] = array('address' => "'Okinawa'");
        $_COOKIE['session_id'] = 'SESSIONID';

        $this->setVariablesOrder('EGPCS');
        $this->object->pollute();

        global $upfile, $upfile_name, $upfile_type, $upfile_size;
        $this->assertEquals($_FILES['upfile']['tmp_name'], $upfile);
        $this->assertEquals($_FILES['upfile']['name'], $upfile_name);
        $this->assertEquals($_FILES['upfile']['type'], $upfile_type);
        $this->assertEquals($_FILES['upfile']['size'], $upfile_size);

        global $article_id;
        $this->assertEquals($_POST['article_id'], $article_id);

        global $secret_info;
        $this->assertEquals($_GET['secret_info'], $secret_info);

        global $session_id;
        $this->assertEquals($_COOKIE['session_id'], $session_id);
    }

    /**
     * <input type="file" name="music[]">
     * <input type="file" name="music[]">
     * <input type="file" name="movie">
     */
    public function testPollutePostMultipleFile()
    {
        $this->setUpMethod();

        $_FILES['music'] = array(
            'tmp_name' => array('/tmp/aqwerft', '/tmp/gyhujiko'),
            'size'     => array(123, 456)
        );

        $_FILES['movie'] = array(
            'tmp_name' => '/tmp/xdcfvgbhjn',
            'size'     => 789
        );

        $this->setVariablesOrder('EGPCS');
        $this->object->pollute();

        global $music, $music_size;
        $this->assertEquals($_FILES['music']['tmp_name'], $music);
        $this->assertEquals($_FILES['music']['size'], $music_size);

        global $movie, $movie_size;
        $this->assertEquals($_FILES['movie']['tmp_name'], $movie);
        $this->assertEquals($_FILES['movie']['size'], $movie_size);
    }

    public function testPolluteOverwriteVariableOrder()
    {
        $this->setUpMethod();

        $_GET['id'] = 'get';
        $_POST['id'] = 'post';

        $this->setVariablesOrder('gpg');
        $this->object->pollute();

        global $id;
        $this->assertEquals($_POST['id'], $id);
    }

    public function testPolluteOverwriteArrayToArray()
    {
        $this->setUpMethod();

        $_GET['foo'] = array('bar' => 'baz');
        $_POST['foo'] = array('spam' => 'ham');

        $this->setVariablesOrder('gp');
        $this->object->pollute();

        global $foo;
        $this->assertEquals(array('bar' => 'baz', 'spam' => 'ham'), $foo);
    }

    public function testPolluteOverwriteNestedArrayToNestedArray()
    {
        $this->setUpMethod();

        $_GET['foo'] = array('bar' => array('baz' => '123'));
        $_POST['foo'] = array('bar' => array('spam' => 'ham'));

        $this->setVariablesOrder('gp');
        $this->object->pollute();

        global $foo;
        $this->assertEquals(
            array(
                'bar' => array(
                    'baz' => '123',
                    'spam' => 'ham'
                )
            ),
            $foo
        );
    }

    public function testPolluteOverwriteSameKeyOfArray()
    {
        $this->setUpMethod();

        $_GET['foo'] = array('bar' => 'get', 'nested' => array('baz' => 'get'), 'only_get' => 'get');
        $_POST['foo'] = array('bar' => 'post', 'nested' => array('baz' => 'post'));
        $_GET['list'] = array('get0', 'get1');
        $_POST['list'] = array('post0');

        $this->setVariablesOrder('gp');
        $this->object->pollute();

        global $foo, $list;
        $this->assertEquals(
            array('bar' => 'post', 'nested' => array('baz' => 'post'), 'only_get' => 'get'),
            $foo
        );
        $this->assertEquals(array('post0', 'get1'), $list);
    }

    public function testPolluteServer()
    {
        $this->setUpMethod();

        $_SERVER['HTTP_USER_AGENT'] = "it's";

        $this->setVariablesOrder('s');
        $this->object->pollute();

        global $HTTP_USER_AGENT;
        $this->assertSame("it's", $HTTP_USER_AGENT);
    }

    /**
     * variables_order cannot be changed by ini_set(), so read it in another process.
     */
    public function testGetInjectVariablesReadsVariablesOrder()
    {
        $code = 'require ' . var_export(__DIR__ . '/bootstrap.php', true) . ';'
            . 'class R extends Gongo\MercifulPolluter\Request {'
            . ' public function get() { return $this->getInjectVariables(); }'
            . '}'
            . '$r = new R; echo json_encode($r->get());';

        $expected = array(
            'PG'    => '["p","g"]',
            'EGPCS' => '["e","g","p","c","s"]',
        );
        foreach ($expected as $order => $json) {
            $output = shell_exec(
                escapeshellarg(PHP_BINARY) . " -d variables_order={$order} -r " . escapeshellarg($code)
            );
            $this->assertSame($json, $output);
        }
    }

    public function testPolluteOverwriteScalarToArray()
    {
        $this->setUpMethod();

        $_GET['foo'] = 'bar';
        $_POST['foo'] = array('spam' => 'ham');

        $this->setVariablesOrder('gp');
        $this->object->pollute();

        global $foo;
        $this->assertEquals(array('spam' => 'ham'), $foo);
    }

    public function testPolluteOverwriteArrayToScalar()
    {
        $this->setUpMethod();

        $_GET['foo'] = array('bar' => 'baz');
        $_POST['foo'] = 'ham';

        $this->setVariablesOrder('gp');
        $this->object->pollute();

        global $foo;
        $this->assertEquals('ham', $foo);
    }

    public function testPolluteOverwriteArrayToScalarToArray()
    {
        $this->setUpMethod();

        $_GET['foo'] = array('bar' => 'baz');
        $_POST['foo'] = 'ham';
        $_COOKIE['foo'] = array('spam' => 'ham');

        $this->setVariablesOrder('gpc');
        $this->object->pollute();

        global $foo;
        $this->assertEquals(array('spam' => 'ham'), $foo);
    }

    public function testPolluteOverwriteArrayToArrayToScalar()
    {
        $this->setUpMethod();
        $_GET['foo'] = array('bar' => 'baz');
        $_POST['foo'] = array('spam' => 'ham');
        $_COOKIE['foo'] = 'ham';

        $this->setVariablesOrder('gpc');
        $this->object->pollute();

        global $foo;
        $this->assertEquals('ham', $foo);
    }

    public function testPolluteEnableMagicQuotesGpc()
    {
        $this->setUpMethod();

        $_ENV['TOKEN'] = "foo'bar";
        $_GET['name_1'] = "baz'piyo_get";
        $_GET['personal_info_1'] = array('address' => "'Okinawa'");
        $_POST['name_2'] = "baz'piyo_post";
        $_POST['personal_info_2'] = array('address' => "'Tokyo'");
        $_COOKIE['name_3'] = "baz'piyo_cookie";
        $_COOKIE['personal_info_3'] = array('address' => "'Kanagawa'");
        $_REQUEST = array_merge($_GET, $_POST, $_COOKIE);

        $this->setVariablesOrder('egpc');
        $this->object->enableMagicQuotesGpc();
        $this->object->pollute();

        global $TOKEN;
        $this->assertEquals("foo'bar", $TOKEN);
        $this->assertEquals("foo'bar", $_ENV['TOKEN']);

        global $name_1, $personal_info_1, $name_2, $personal_info_2, $name_3, $personal_info_3;
        $this->assertEquals("baz\'piyo_get", $name_1);
        $this->assertEquals("baz\'piyo_get", $_GET['name_1']);
        $this->assertEquals("\'Okinawa\'", $personal_info_1['address']);
        $this->assertEquals("\'Okinawa\'", $_GET['personal_info_1']['address']);

        $this->assertEquals("baz\'piyo_post", $name_2);
        $this->assertEquals("baz\'piyo_post", $_POST['name_2']);
        $this->assertEquals("\'Tokyo\'", $personal_info_2['address']);
        $this->assertEquals("\'Tokyo\'", $_POST['personal_info_2']['address']);

        $this->assertEquals("baz\'piyo_cookie", $name_3);
        $this->assertEquals("baz\'piyo_cookie", $_COOKIE['name_3']);
        $this->assertEquals("\'Kanagawa\'", $personal_info_3['address']);
        $this->assertEquals("\'Kanagawa\'", $_COOKIE['personal_info_3']['address']);

        $this->assertEquals("baz\'piyo_get", $_REQUEST['name_1']);
        $this->assertEquals("\'Okinawa\'", $_REQUEST['personal_info_1']['address']);
        $this->assertEquals("baz\'piyo_post", $_REQUEST['name_2']);
        $this->assertEquals("\'Tokyo\'", $_REQUEST['personal_info_2']['address']);
        $this->assertEquals("baz\'piyo_cookie", $_REQUEST['name_3']);
        $this->assertEquals("\'Kanagawa\'", $_REQUEST['personal_info_3']['address']);
    }

    public function testPolluteEnableMagicQuotesGpcEscapesKeys()
    {
        $this->setUpMethod();

        $_GET["it's"] = 'a';
        $_GET['nested'] = array("it's" => array("deep'er" => 'b'));
        $_REQUEST = $_GET;

        $this->setVariablesOrder('g');
        $this->object->enableMagicQuotesGpc();
        $this->object->pollute();

        $this->assertEquals('a', $_GET["it\\'s"]);
        $this->assertEquals('b', $_GET['nested']["it\\'s"]["deep\\'er"]);
        $this->assertEquals('b', $_REQUEST['nested']["it\\'s"]["deep\\'er"]);

        global $nested;
        $this->assertEquals('b', $nested["it\\'s"]["deep\\'er"]);
    }

    public function testPolluteEnableMagicQuotesGpcEscapesFiles()
    {
        $this->setUpMethod();

        $_FILES['upfile'] = array(
            'tmp_name' => "/tmp/it's.txt",
            'name'     => "it's.txt",
            'type'     => "text/plain'",
            'size'     => 123
        );
        $_FILES['music'] = array(
            'tmp_name' => array("k'1" => "/tmp/a'1"),
            'name'     => array("k'1" => "a'1.mp3"),
            'type'     => array("k'1" => "audio/mpeg"),
            'size'     => array("k'1" => 456)
        );

        $this->setVariablesOrder('g');
        $this->object->enableMagicQuotesGpc();
        $this->object->pollute();

        global $upfile, $upfile_name, $upfile_type, $upfile_size, $music, $music_name;
        $this->assertEquals("/tmp/it's.txt", $upfile);
        $this->assertEquals("it\\'s.txt", $upfile_name);
        $this->assertEquals("text/plain\\'", $upfile_type);
        $this->assertSame(123, $upfile_size);
        $this->assertEquals("/tmp/a'1", $music["k\\'1"]);
        $this->assertEquals("a\\'1.mp3", $music_name["k\\'1"]);
        $this->assertEquals("a\\'1.mp3", $_FILES['music']['name']["k\\'1"]);
    }

    public function testPolluteEnableMagicQuotesGpcKeepsEmptyFile()
    {
        $this->setUpMethod();

        $_FILES['empty'] = array();

        $this->setVariablesOrder('g');
        $this->object->enableMagicQuotesGpc();
        $this->object->pollute();

        $this->assertSame(array('empty' => array()), $_FILES);
    }

    public function testPolluteEnableMagicQuotesGpcDoesNotEscapeServer()
    {
        $this->setUpMethod();

        $_SERVER['HTTP_USER_AGENT'] = "it's";

        $this->setVariablesOrder('s');
        $this->object->enableMagicQuotesGpc();
        $this->object->pollute();

        global $HTTP_USER_AGENT;
        $this->assertSame("it's", $HTTP_USER_AGENT);
        $this->assertSame("it's", $_SERVER['HTTP_USER_AGENT']);
    }

    public function testPolluteDisableMagicQuotesGpc()
    {
        $this->setUpMethod();

        $_GET['name'] = "it's";

        $this->setVariablesOrder('g');
        $this->object->enableMagicQuotesGpc();
        $this->object->disableMagicQuotesGpc();
        $this->object->pollute();

        global $name;
        $this->assertSame("it's", $name);
        $this->assertSame("it's", $_GET['name']);
    }

    /**
     * http://example.com/?foo=123&bar=baz&_GET[foo]=Cracked&_GET[bar]=Cracked
     *
     * @see https://github.com/gongo/merciful-polluter/issues/2
     */
    public function testPolluteSpecifiedBlacklist()
    {
        $this->setUpMethod();

        $_GET['foo']  = '123';
        $_GET['bar']  = 'baz';
        $_GET['_GET'] = array(
            'foo' => 'Cracked',
            'bar' => 'Cracked'
        );

        $this->setVariablesOrder('g');
        $this->object->pollute();

        global $foo;
        $this->assertEquals('123', $_GET['foo']);
        $this->assertEquals('123', $foo);

        global $bar;
        $this->assertEquals('baz', $_GET['bar']);
        $this->assertEquals('baz', $bar);
    }

    public function testPolluteNotReportByDefault()
    {
        $this->setUpMethod();

        $_GET['id'] = '1';

        $errored = false;
        set_error_handler(function () use (&$errored) {
            $errored = true;
        });

        $this->setVariablesOrder('g');
        $this->object->pollute();

        restore_error_handler();

        $this->assertFalse($errored);
    }

    public function testPolluteReportWithDefaultReporter()
    {
        $this->setUpMethod();

        $_SERVER['SCRIPT_NAME'] = '/admin/edit.php';
        $_SERVER['HTTP_HOST'] = 'example.com';
        $_ENV['TOKEN'] = 'secret';
        $_FILES['upfile'] = array('tmp_name' => '/tmp/aqwsedrftgyhujik.txt');
        $_GET['id'] = '1';
        $_POST["it's"] = '2';

        $errors = array();
        set_error_handler(function ($errno, $errstr) use (&$errors) {
            $errors[] = array($errno, $errstr);
        });

        $this->setVariablesOrder('egpcs');
        $this->object->enableReport();
        $this->object->pollute();

        restore_error_handler();

        $this->assertEquals(
            array(
                array(
                    E_USER_DEPRECATED,
                    "MercifulPolluter: 2 variables injected in /admin/edit.php (may depend on register_globals): "
                    . "\$upfile from \$_FILES['upfile']['tmp_name'], \$id from \$_GET['id']"
                ),
            ),
            $errors
        );
    }

    public function testPolluteReportWithDefaultReporterLimitsList()
    {
        $this->setUpMethod();

        unset($_SERVER['SCRIPT_NAME']);
        for ($i = 1; $i <= 12; $i++) {
            $_GET["a{$i}"] = '1';
        }

        $errors = array();
        set_error_handler(function ($errno, $errstr) use (&$errors) {
            $errors[] = $errstr;
        });

        $this->setVariablesOrder('g');
        $this->object->enableReport();
        $this->object->pollute();

        restore_error_handler();

        $this->assertCount(1, $errors);
        $this->assertStringStartsWith(
            "MercifulPolluter: 12 variables injected (may depend on register_globals): \$a1 from \$_GET['a1'], ",
            $errors[0]
        );
        $this->assertStringEndsWith("\$a10 from \$_GET['a10'] and 2 more", $errors[0]);
    }

    public function testPolluteReportWithDefaultReporterListsExactlyLimit()
    {
        $this->setUpMethod();

        unset($_SERVER['SCRIPT_NAME']);
        for ($i = 1; $i <= 10; $i++) {
            $_GET["a{$i}"] = '1';
        }

        $errors = array();
        set_error_handler(function ($errno, $errstr) use (&$errors) {
            $errors[] = $errstr;
        });

        $this->setVariablesOrder('g');
        $this->object->enableReport();
        $this->object->pollute();

        restore_error_handler();

        $this->assertCount(1, $errors);
        $this->assertStringStartsWith('MercifulPolluter: 10 variables injected ', $errors[0]);
        $this->assertStringEndsWith("\$a10 from \$_GET['a10']", $errors[0]);
    }

    public function testPolluteReportWithDefaultReporterReportsMultibyteNames()
    {
        $this->setUpMethod();

        unset($_SERVER['SCRIPT_NAME']);
        $_GET['名前'] = '1';

        $errors = array();
        set_error_handler(function ($errno, $errstr) use (&$errors) {
            $errors[] = $errstr;
        });

        $this->setVariablesOrder('g');
        $this->object->enableReport();
        $this->object->pollute();

        restore_error_handler();

        $this->assertEquals(
            array(
                "MercifulPolluter: 1 variable injected (may depend on register_globals): \$名前 from \$_GET['名前']"
            ),
            $errors
        );
    }

    public function testPolluteReportWithDefaultReporterSkipsInvalidNames()
    {
        $this->setUpMethod();

        $_SERVER['SCRIPT_NAME'] = '/index.php/<script>alert(1)</script>';
        $_GET["a\nPHP Fatal error: forged"] = '1';
        $_GET['<script>alert(1)</script>'] = '1';
        $_GET['id'] = '1';

        $errors = array();
        set_error_handler(function ($errno, $errstr) use (&$errors) {
            $errors[] = $errstr;
        });

        $this->setVariablesOrder('g');
        $this->object->enableReport();
        $this->object->pollute();

        restore_error_handler();

        $this->assertEquals(
            array(
                "MercifulPolluter: 1 variable injected (may depend on register_globals): \$id from \$_GET['id']"
            ),
            $errors
        );
    }

    public function testPolluteReportWithDefaultReporterCountsLongNames()
    {
        $this->setUpMethod();

        unset($_SERVER['SCRIPT_NAME']);
        $_GET['id'] = '1';
        $_GET[str_repeat('a', 64)] = '1';
        $_GET[str_repeat('b', 65)] = '1';

        $errors = array();
        set_error_handler(function ($errno, $errstr) use (&$errors) {
            $errors[] = $errstr;
        });

        $this->setVariablesOrder('g');
        $this->object->enableReport();
        $this->object->pollute();

        restore_error_handler();

        $longest = str_repeat('a', 64);
        $this->assertEquals(
            array(
                "MercifulPolluter: 3 variables injected (may depend on register_globals): "
                . "\$id from \$_GET['id'], \${$longest} from \$_GET['{$longest}']; "
                . "1 with names longer than 64 bytes (use setReporter() to see them)"
            ),
            $errors
        );
    }

    /**
     * Long names alone must not look like "nothing was injected".
     */
    public function testPolluteReportWithDefaultReporterCountsOnlyLongNames()
    {
        $this->setUpMethod();

        unset($_SERVER['SCRIPT_NAME']);
        $_GET[str_repeat('a', 65)] = '1';

        $errors = array();
        set_error_handler(function ($errno, $errstr) use (&$errors) {
            $errors[] = $errstr;
        });

        $this->setVariablesOrder('g');
        $this->object->enableReport();
        $this->object->pollute();

        restore_error_handler();

        $this->assertEquals(
            array(
                "MercifulPolluter: 1 variable injected (may depend on register_globals): "
                . "1 with names longer than 64 bytes (use setReporter() to see them)"
            ),
            $errors
        );
    }

    public function testPolluteReportWithDefaultReporterIgnoresServerAndEnv()
    {
        $this->setUpMethod();

        $_SERVER['HTTP_HOST'] = 'example.com';
        $_ENV['TOKEN'] = 'secret';

        $errored = false;
        set_error_handler(function () use (&$errored) {
            $errored = true;
        });

        $this->setVariablesOrder('es');
        $this->object->enableReport();
        $this->object->pollute();

        restore_error_handler();

        $this->assertFalse($errored);
    }

    /**
     * An error handler converting E_USER_DEPRECATED to an exception must not stop the injection halfway.
     */
    public function testPolluteReportAfterAllVariablesInjected()
    {
        $this->setUpMethod();

        $_GET['first'] = '1';
        $_POST['second'] = '2';

        set_error_handler(function ($errno, $errstr) {
            throw new \RuntimeException($errstr);
        });

        $this->setVariablesOrder('gp');
        $this->object->enableReport();

        $thrown = null;
        try {
            $this->object->pollute();
        } catch (\RuntimeException $e) {
            $thrown = $e;
        }

        restore_error_handler();

        $this->assertNotNull($thrown);

        global $first, $second;
        $this->assertEquals('1', $first);
        $this->assertEquals('2', $second);
    }

    public function testPolluteReportWithCustomReporter()
    {
        $this->setUpMethod();

        $_FILES['upfile'] = array(
            'tmp_name' => '/tmp/aqwsedrftgyhujik.txt',
            'size'     => 123
        );
        $_GET['id'] = 'get';
        $_GET['_GET'] = array('id' => 'Cracked');
        $_POST['id'] = 'post';
        $_POST["it's"] = 'quoted';
        $_SERVER = array('HTTP_HOST' => 'example.com');

        $calls = array();
        $this->setVariablesOrder('gps');
        $this->object->setReporter(function (array $injectedVariables) use (&$calls) {
            $calls[] = $injectedVariables;
        });
        $this->object->pollute();

        $this->assertEquals(
            array(
                array(
                    array('name' => 'upfile', 'origin' => "\$_FILES['upfile']['tmp_name']"),
                    array('name' => 'upfile_size', 'origin' => "\$_FILES['upfile']['size']"),
                    array('name' => 'id', 'origin' => "\$_GET['id']"),
                    array('name' => 'id', 'origin' => "\$_POST['id']"),
                    array('name' => "it's", 'origin' => "\$_POST['it\\'s']"),
                    array('name' => 'HTTP_HOST', 'origin' => "\$_SERVER['HTTP_HOST']"),
                ),
            ),
            $calls
        );
    }

    public function testPolluteReportDoesNotIncludePreviousVariables()
    {
        $this->setUpMethod();

        $calls = array();
        $this->setVariablesOrder('g');
        $this->object->setReporter(function (array $injectedVariables) use (&$calls) {
            $calls[] = $injectedVariables;
        });

        $_GET = array('first' => '1');
        $this->object->pollute();
        $_GET = array('second' => '2');
        $this->object->pollute();

        $this->assertEquals(
            array(
                array(array('name' => 'first', 'origin' => "\$_GET['first']")),
                array(array('name' => 'second', 'origin' => "\$_GET['second']")),
            ),
            $calls
        );
    }

    public function testPolluteReportIsNotCalledWithoutVariables()
    {
        $this->setUpMethod();

        $calls = array();
        $this->setVariablesOrder('g');
        $this->object->setReporter(function (array $injectedVariables) use (&$calls) {
            $calls[] = $injectedVariables;
        });
        $this->object->pollute();

        $this->assertSame(array(), $calls);
    }

    public function testPolluteReportFromSubclassCallingInjectToGlobal()
    {
        $object = new RequestCallingInjectToGlobal;

        $calls = array();
        $object->setReporter(function (array $injectedVariables) use (&$calls) {
            $calls[] = $injectedVariables;
        });
        $object->polluteCustom(array('custom' => 'value'));

        global $custom;
        $this->assertEquals('value', $custom);
        $this->assertEquals(
            array(
                array(
                    array('name' => 'custom', 'origin' => null),
                ),
            ),
            $calls
        );
    }

    public function testPolluteFilesThroughOverriddenInjectToGlobal()
    {
        $_FILES = array('upfile' => array('tmp_name' => '/tmp/aqwsedrftgyhujik.txt', 'size' => 123));
        unset($GLOBALS['upfile'], $GLOBALS['upfile_size']);

        $object = new RequestSkippingSize;
        $object->pollute();

        $this->assertEquals('/tmp/aqwsedrftgyhujik.txt', $GLOBALS['upfile']);
        $this->assertArrayNotHasKey('upfile_size', $GLOBALS);
    }

    public function testPolluteDisableReport()
    {
        $this->setUpMethod();

        $_GET['id'] = '1';

        $reported = array();
        $this->setVariablesOrder('g');
        $this->object->setReporter(function (array $injectedVariables) use (&$reported) {
            $reported[] = $injectedVariables;
        });
        $this->object->disableReport();
        $this->object->pollute();

        $this->assertEquals(array(), $reported);
    }

    public function testPolluteOnly()
    {
        $this->setUpMethod();

        $_ENV['denied_env'] = '1';
        $_GET['allowed_get'] = '2';
        $_GET['denied_get'] = '3';
        $_POST['allowed_post'] = '4';
        $_POST['denied_post'] = '5';
        $_COOKIE['denied_cookie'] = '6';
        $_SERVER['denied_server'] = '7';

        $this->setVariablesOrder('egpcs');
        $this->object->only(array('allowed_get', 'allowed_post', 'not_requested'));
        $this->object->pollute();

        $this->assertSame('2', $GLOBALS['allowed_get']);
        $this->assertSame('4', $GLOBALS['allowed_post']);
        foreach (array('env', 'get', 'post', 'cookie', 'server') as $source) {
            $this->assertArrayNotHasKey("denied_{$source}", $GLOBALS);
        }
        $this->assertArrayNotHasKey('not_requested', $GLOBALS);
        $this->assertSame('3', $_GET['denied_get']);
    }

    public function testPolluteOnlyWithEmptyArrayInjectsNothing()
    {
        $this->setUpMethod();

        $_FILES['denied_file'] = array('tmp_name' => '/tmp/a', 'size' => 1);
        $_GET['denied_get'] = '1';
        $before = array_keys($GLOBALS);

        $this->setVariablesOrder('egpcs');
        $this->object->only(array());
        $this->object->pollute();

        $this->assertSame($before, array_keys($GLOBALS));
    }

    public function testPolluteOnlyReplacesPreviousNames()
    {
        $this->setUpMethod();

        $_GET = array('first_only' => '1', 'second_only' => '2');

        $this->setVariablesOrder('g');
        $this->object->only(array('first_only'));
        $this->object->only(array('second_only'));
        $this->object->pollute();

        $this->assertArrayNotHasKey('first_only', $GLOBALS);
        $this->assertSame('2', $GLOBALS['second_only']);
    }

    public function testPolluteOnlyComparesInjectedNamesOfFiles()
    {
        $this->setUpMethod();

        $_FILES = array(
            'photo' => array('tmp_name' => '/tmp/photo', 'size' => 1),
            'video' => array('tmp_name' => '/tmp/video', 'size' => 2),
        );

        $this->setVariablesOrder('g');
        $this->object->only(array('photo', 'video_size'));
        $this->object->pollute();

        $this->assertSame('/tmp/photo', $GLOBALS['photo']);
        $this->assertArrayNotHasKey('photo_size', $GLOBALS);
        $this->assertArrayNotHasKey('video', $GLOBALS);
        $this->assertSame(2, $GLOBALS['video_size']);
    }

    public function testPolluteOnlyIsCaseSensitive()
    {
        $this->setUpMethod();

        $_GET = array('CaseName' => '1', 'casename' => '2');

        $this->setVariablesOrder('g');
        $this->object->only(array('casename'));
        $this->object->pollute();

        $this->assertArrayNotHasKey('CaseName', $GLOBALS);
        $this->assertSame('2', $GLOBALS['casename']);
    }

    /**
     * Loosely, 0 == 'id' is true on PHP 7 and earlier, and 1 == '01' is true on all versions.
     *
     * Check what injectToGlobal() receives, because the ignoring list also drops 0 on PHP 7 and earlier.
     */
    public function testPolluteOnlyComparesIntegerKeysAsStrings()
    {
        $_FILES = array();
        $_GET = array(0 => 'zero', 1 => 'one', 2 => 'two');

        $object = new RequestRecordingVariables;
        $object->only(array('id', '01', '2'));
        $object->pollute();

        $this->assertSame(array(2 => 'two'), $object->received);
    }

    public function testPolluteOnlyCannotAllowIgnoredVariables()
    {
        $this->setUpMethod();

        $_GET = array('_SERVER' => 'Cracked', 'GLOBALS' => 'Cracked', '_GET' => 'Cracked', 'not_ignored' => '1');
        $get = $_GET;
        $server = $_SERVER;

        $this->setVariablesOrder('g');
        $this->object->only(array('_SERVER', 'GLOBALS', '_GET', 'not_ignored'));
        $this->object->pollute();

        $this->assertSame($get, $_GET);
        $this->assertSame($server, $_SERVER);
        $this->assertSame('1', $GLOBALS['not_ignored']);
    }

    public function testPolluteOnlyDoesNotAffectMagicQuotesGpc()
    {
        $this->setUpMethod();

        $_GET = array('quoted_allowed' => "it's", 'quoted_denied' => "it's");

        $this->setVariablesOrder('g');
        $this->object->enableMagicQuotesGpc();
        $this->object->only(array('quoted_allowed'));
        $this->object->pollute();

        $this->assertSame(array('quoted_allowed' => "it\\'s", 'quoted_denied' => "it\\'s"), $_GET);
        $this->assertSame("it\\'s", $GLOBALS['quoted_allowed']);
        $this->assertArrayNotHasKey('quoted_denied', $GLOBALS);
    }

    public function testPolluteOnlyReportsOnlyInjectedVariables()
    {
        $this->setUpMethod();

        $_GET = array('id' => '1', 'denied_get' => '2');

        $calls = array();
        $this->setVariablesOrder('g');
        $this->object->setReporter(function (array $injectedVariables) use (&$calls) {
            $calls[] = $injectedVariables;
        });
        $this->object->only(array('id', 'not_requested'));
        $this->object->pollute();

        $this->assertSame(
            array(array(array('name' => 'id', 'origin' => "\$_GET['id']"))),
            $calls
        );
    }

    public function testPolluteOnlyFromSubclassCallingInjectToGlobal()
    {
        $object = new RequestCallingInjectToGlobal;
        $object->only(array('custom_allowed'));
        $object->polluteCustom(array('custom_allowed' => '1', 'custom_denied' => '2'));

        $this->assertSame('1', $GLOBALS['custom_allowed']);
        $this->assertArrayNotHasKey('custom_denied', $GLOBALS);
    }

    private function setUpMethod()
    {
        $this->object = $this->createMockWithMethods(
            'Gongo\MercifulPolluter\Request',
            array('getInjectVariables')
        );
    }

    private function setVariablesOrder($value)
    {
        $this->object->method('getInjectVariables')
                     ->willReturn(str_split(strtolower($value)));
    }
}

/**
 * A subclass calling `injectToGlobal()` directly, as existing users may do.
 */
class RequestCallingInjectToGlobal extends Request
{
    public function polluteCustom(array $variables)
    {
        $this->injectToGlobal($variables);
        $this->flushReport();
    }
}

/**
 * A subclass overriding `injectToGlobal()`, as existing users may do.
 */
class RequestSkippingSize extends Request
{
    protected function injectToGlobal(array $theVariables)
    {
        unset($theVariables['upfile_size']);
        parent::injectToGlobal($theVariables);
    }

    protected function getInjectVariables()
    {
        return array();
    }
}

/**
 * A subclass overriding `injectToGlobal()` without calling the parent.
 */
class RequestRecordingVariables extends Request
{
    public $received = array();

    protected function injectToGlobal(array $theVariables)
    {
        $this->received += $theVariables;
    }

    protected function getInjectVariables()
    {
        return array('g');
    }
}
