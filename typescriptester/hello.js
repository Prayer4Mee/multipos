function greet(name) {
    return "".concat(name, "!");
}
var message = greet("Me too!");
function car(brand) {
    return "You want a ".concat(brand, "?");
}
var branding = car("Bugatti");
console.log(branding + ' ' + message);
function person(fullName) {
    return "".concat(fullName);
}
function colors(color) {
    return "".concat(color);
}
function aged(age) {
    return (age + 1);
}
var name1 = person("John Doe");
var color2 = colors("blue");
var numero = aged(24);
var sentence = "My name is " + name1 + " and I'm " + numero + " years old" +
    ". My favorite color is " + color2 + "!";
console.log(sentence);
