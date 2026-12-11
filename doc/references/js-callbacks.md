# JavaScript callbacks

## Defining callbacks

**Method 1:**

```js
var callback = function (arg) {
    alert('go');
    //...
};
```

**Method 2:**

```js
import * as callbackManager from '@e-commit/crud-bundle/js/callback-manager.js';

callbackManager.registerCallback('my_callback_name', function (arg) {
    alert('go');
});
```


**Handling several callbacks:**

```js
var callbacks = [
    //Callback 1
    function (arg) {
        alert('go');
        //...
    },
    
    //Callback 2
    'my_callback_name' //Callback registered by name (see method 2 above)
];

//Handling of the priorities (default priority = 0). The highest priority is executed first.
//At equal priority, the callbacks are executed in the order of declaration.
var callbacks = [
    //Callback 1
    {
        callback: function (arg) {
            alert('go');
            //...
        },
        priority: 10
    },
    
    //Callback 2
    {
        callback: 'my_callback_name', //Callback registered by name (see method 2 above)
        priority: 20
    }
];
```


## Managing the registered callbacks

Functions of `js/callback-manager.js`:

| Function | Description |
| -------- | ----------- |
| `registerCallback(name, callback)` | Registers a callback. Replaces the callback already registered with this name, if any |
| `isCallbackRegistered(name)` | Returns `true` if a callback is registered with this name |
| `getRegisteredCallback(name)` | Returns the callback. If it does not exist, returns `null` and displays an error in the console |
| `clear()` | Removes all the registered callbacks |

The callbacks are registered for the whole page. A callback can be registered after the elements that use it, but before it is
run: otherwise, it is ignored and an error is displayed in the console.


## Calling callbacks

The `runCallback` function must be called with the following arguments:
* Callback or list of callbacks
* Argument(s) passed when calling each callback


The first argument of the `runCallback` function is a callback or a list of callbacks. A callback (single or within the array) can be:
* 1 JavaScript callback (see method 1 above)
* 1 name of a callback registered with the `registerCallback` method (see method 2 above)
* 1 object with the `callback` and `priority` properties (see above)


```js
import runCallback from '@e-commit/crud-bundle/js/callback.js';

//Example with a single callback
//See the previous paragraph
//var callback = 
runCallback(callback, '5');

//Example with an array of callbacks
var callbacks = [
    //... See the previous paragraph
];
runCallback(callbacks, '5');
```

Example with a callback with several arguments:

```js
import runCallback from '@e-commit/crud-bundle/js/callback.js';

var callback = function (arg1, arg2) {
    var sum = arg1 + arg2;
    alert(sum);
};
runCallback(callback, 10, 5); //Display "15"
```
