function reverseString(str) {
    return str.split('').reverse().join('');
}

let text = "hello moto";
let reversed = reverseString(text);

console.log("Reversed string: " + reversed);
