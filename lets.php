<?= '<!DOCTYPE html><META CHARSET=UTF-8>' ?>
<script type=module>
    import {CUSTOMDSL} from './custom-dsl.js';

    globalThis.CUSTOMDSL = CUSTOMDSL;
</script>
<pre id=pre></pre>
<script type=text/custom-dsl is=custom-dsl data-output-tag=pre>
    import object 'sites.json';
    print "hello\x20world\\! \u263a\ufe0f";
</script>
