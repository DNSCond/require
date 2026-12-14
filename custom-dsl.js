// custom dsl
export class CUSTOMDSL extends HTMLScriptElement {
    constructor() {
        super();
    }

    connectedCallback() {
        this.execute(this.compile(this.parse()));
    }

    parse() {
        const array = Array();
        if (this.getAttribute('type') !== 'text/custom-dsl') {
            throw TypeError("Type Must be 'text/custom-dsl'");
        }
        let state = 'hello';
        // noinspection JSPrimitiveTypeWrapperUsage
        const utf16 = this.stringToUTF16(), temporary = new Array;
        for (let i = 0; i < utf16.length; i++) {
            if (utf16[i] === 39 && state !== 'double-string') {
                if (state === 'single-string') {
                    array[array.length] = {type: 'string', value: this.asString(temporary)};
                    state = 'hello';
                    temporary.length = 0;
                    continue;
                }
                state = 'single-string';
                continue;
            } else if (state === 'single-string') {
                temporary[temporary.length] = utf16[i];
                continue;
            } else if (utf16[i] === 34) {
                if (state === 'double-string') {
                    array[array.length] = {type: 'string', value: this.asString(temporary)};
                    state = 'hello';
                    temporary.length = 0;
                    continue;
                }
                state = 'double-string';
                continue;
            } else if (state === 'double-string') {
                const charcode = utf16[i];
                if (charcode === 92) {
                    if (i + 1 >= utf16.length)
                        throw new DOMException('End of String reached', 'SyntaxError');
                    let continue_ = false;
                    const isAsciiHex = int => int <= 70 && int >= 65 || int <= 57 && int >= 48 || int <= 102 && int >= 97;
                    switch (utf16[i + 1]) {
                        case 92:
                            continue_ = true;
                            break;
                        case 117: {
                            if (i + 5 >= utf16.length)
                                throw new DOMException('End of String reached', 'SyntaxError');
                            if (asciiDigiLetter.has(utf16[i + 2]) && asciiDigiLetter.has(utf16[i + 3]) &&
                                asciiDigiLetter.has(utf16[i + 4]) && asciiDigiLetter.has(utf16[i + 5])) {
                                if (isAsciiHex(utf16[i + 2]) && isAsciiHex(utf16[i + 3]) &&
                                    isAsciiHex(utf16[i + 4]) && isAsciiHex(utf16[i + 5])) {
                                    temporary[temporary.length] = Number('0x' + this.asString([
                                        utf16[i + 2], utf16[i + 3], utf16[i + 4], utf16[i + 5]]));
                                    continue_ = true;
                                    i += 5;
                                }
                            }
                            break;
                        }
                        case 120: {
                            if (i + 3 >= utf16.length)
                                throw new DOMException('End of String reached', 'SyntaxError');
                            if (asciiDigiLetter.has(utf16[i + 2]) && asciiDigiLetter.has(utf16[i + 3])) {
                                if ((utf16[i + 2] <= 70 && utf16[i + 2] >= 65 || utf16[i + 2] <= 57 && utf16[i + 2] >= 48 || utf16[i + 2] <= 102 && utf16[i + 2] >= 97) &&
                                    (utf16[i + 3] <= 70 && utf16[i + 3] >= 65 || utf16[i + 3] <= 57 && utf16[i + 3] >= 48 || utf16[i + 3] <= 102 && utf16[i + 3] >= 97)) {
                                    temporary[temporary.length] = Number('0x' + this.asString([utf16[i + 2], utf16[i + 3]]));
                                    continue_ = true;
                                    i += 3;
                                }
                            }
                            break;
                        }
                    }
                    if (continue_) continue;
                }
                temporary[temporary.length] = charcode;
                continue;
            } else if (utf16[i] === 59) {
                array[array.length] = {type: 'end'};
                continue;
            } else if (spaces.has(utf16[i])) {
                if (temporary.length) {
                    // noinspection EqualityComparisonWithCoercionJS,JSIncompatibleTypesComparison
                    if (temporary == '105,109,112,111,114,116') {
                        temporary.length = 0;
                        array[array.length] = {keyword: 'import'};
                    } else {
                        array[array.length] = {identifier: this.asString(temporary)};
                        temporary.length = 0;
                    }
                }
                continue;
            }
            temporary[temporary.length] = utf16[i];
        }
        if (temporary.length) {
            console.error(this.asString(temporary));
            throw new DOMException('Unfinished Syntax', 'SyntaxError');
        } else return array;
    }

    compile(program) {
        return program;
    }

    execute(program) {
        const output = JSON.stringify(program, null, 2);
        console.log(output);
        if (this.dataset.outputTag) {
            const out = this.ownerDocument.getElementById(this.dataset.outputTag);
            if (out) out.textContent = output;
        }
    }

    asString(temporary) {
        return Reflect.apply(String.fromCharCode, String, temporary);
    }

    static stringToUTF16(strx) {
        const str = `${strx}`, uint16 = new Uint16Array(str.length);
        for (let i = 0; i < str.length; i++) uint16[i] = str.charCodeAt(i);
        return uint16;
    }

    stringToUTF16() {
        return this.constructor.stringToUTF16(this.text);
    }
}

const spaces = new Set(CUSTOMDSL.stringToUTF16('\x20\t\v\f\r\n')),
    asciiDigit = new Set(CUSTOMDSL.stringToUTF16('0123456789')),
    asciiLetter = new Set(CUSTOMDSL.stringToUTF16('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZabcdefgh')),
    asciiDigiLetter = new Set([...asciiDigit, ...asciiLetter]);
customElements.define('custom-dsl', CUSTOMDSL, {extends: 'script'});
