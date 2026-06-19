(function () {
    var node = document.getElementById('selo-config');
    if (!node || !node.textContent) {
        window.SELO_CONFIG = {};
        return;
    }
    try {
        window.SELO_CONFIG = JSON.parse(node.textContent);
    } catch (e) {
        window.SELO_CONFIG = {};
    }
})();
