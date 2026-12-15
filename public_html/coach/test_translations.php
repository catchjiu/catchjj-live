<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Translations</title>
</head>
<body>
    <h1>Test Translations</h1>
    <button onclick="testTranslations()">Test Translations</button>
    <div id="result"></div>

    <script>
    // Define translations globally to avoid scope issues
    const translations = {
        'en': {
            'test': 'Test in English',
            'hello': 'Hello'
        },
        'zh': {
            'test': '測試用中文',
            'hello': '你好'
        }
    };

    // Test function
    function testTranslations() {
        console.log('Translations object:', translations);
        console.log('English test:', translations['en']['test']);
        console.log('Chinese test:', translations['zh']['test']);
        
        document.getElementById('result').innerHTML = `
            <p>Translations loaded successfully!</p>
            <p>English: ${translations['en']['test']}</p>
            <p>Chinese: ${translations['zh']['test']}</p>
        `;
    }

    // Test immediately
    console.log('Script loaded, translations:', translations);
    </script>
</body>
</html>

