function greet (name: string) : string {
    return `${name}!`;
}
const message: string = greet("Me too!");


function car (brand: string) : string {
    return `You want a ${brand}?`;
}
const branding: string = car("Bugatti");

console.log(branding + ' ' + message);

function person (fullName: string) : string {
    return `${fullName}`;
}
function colors (color: string) : string {
    return `${color}`;
}
function aged (age: number) {
    return (age + 1);
}
let name1: string = person("John Doe");
let color2: string = colors("blue");
let numero = aged(24);
let sentence: string = "My name is " + name1 + " and I'm " + numero + " years old" + 
". My favorite color is " + color2 + "!";
console.log(sentence);
